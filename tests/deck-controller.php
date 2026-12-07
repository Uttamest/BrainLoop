<?php
declare(strict_types=1);

// CSV controller checks with synthetic request/store collaborators; no application bootstrap.
namespace BrainLoop\DeckTests {
    final class RedirectSignal extends \RuntimeException {}
    final class AbortSignal extends \RuntimeException {}

    final class DeckStore
    {
        public array $calls = [];
        public array $imports = [];
        public bool $available = true;

        public function deck(int $id, int $owner): ?array
        {
            $this->calls[] = ['deck', $id, $owner];
            return $this->available ? ['id' => $id, 'title' => 'Synthetic practice deck'] : null;
        }

        public function importCards(int $deckId, int $owner, array $rows): int
        {
            $this->imports[] = compact('deckId', 'owner', 'rows');
            return count($rows);
        }
    }

    final class Harness
    {
        public static DeckStore $store;
        public static array $uploads = [];
        public static array $renders = [];
        public static array $flashes = [];

        public static function reset(): void
        {
            self::$store = new DeckStore();
            self::$uploads = self::$renders = self::$flashes = [];
            $_GET = $_POST = $_FILES = $_SESSION = [];
            $_SERVER['REQUEST_METHOD'] = 'GET';
        }
    }
}

namespace App\Controllers {
    use BrainLoop\DeckTests\{AbortSignal, Harness, RedirectSignal};

    function require_user(): array { return ['id' => '17']; }
    function render(string $page, array $data, int $status = 200): void
    {
        Harness::$renders[] = compact('page', 'data', 'status');
    }
    function flash(string $message, string $type = 'success'): void
    {
        Harness::$flashes[] = compact('message', 'type');
    }
    function redirect(string $path): never { throw new RedirectSignal($path); }
    function abort_request(int $status = 404, string $message = ''): never
    {
        throw new AbortSignal($message, $status);
    }
    function is_uploaded_file(string $path): bool
    {
        // Only temporary fixtures explicitly registered by this runner are upload stand-ins.
        return isset(Harness::$uploads[$path]);
    }
}

namespace {
    use App\Controllers\DeckController;
    use BrainLoop\DeckTests\{AbortSignal, Harness, RedirectSignal};

    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
    require __DIR__ . '/../app/core/helpers.php';
    require __DIR__ . '/../app/controllers/DeckController.php';

    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    function same(mixed $expected, mixed $actual, string $reason): void
    {
        if ($expected !== $actual) { throw new RuntimeException($reason); }
    }

    function controller(): DeckController
    {
        return new DeckController(Harness::$store, []);
    }

    function response(): array
    {
        same(1, count(Harness::$renders), 'One import response is expected');
        $response = Harness::$renders[0];
        same('import', $response['page'], 'Invalid imports must return to the import form');
        same(7, $response['data']['deck']['id'], 'Keep the selected deck available');
        return $response['data'];
    }

    function rejected(): string
    {
        $message = response()['errors']['csv'] ?? '';
        same(true, is_string($message) && $message !== '', 'A useful CSV field error is required');
        same([], Harness::$store->imports, 'A rejected upload must not persist any rows');
        same([], Harness::$flashes, 'A rejected upload must not report success');
        return $message;
    }

    function imported(array $rows): void
    {
        try {
            controller()->import(7);
            throw new RuntimeException('Successful import must redirect');
        } catch (RedirectSignal $signal) {
            same('/decks/7', $signal->getMessage(), 'Successful import returns to its deck');
        }
        same([['deckId' => 7, 'owner' => 17, 'rows' => $rows]], Harness::$store->imports,
            'Only the complete validated rows and authenticated owner reach persistence');
        same([['message' => count($rows) . ' flashcards imported successfully.', 'type' => 'success']],
            Harness::$flashes, 'Success feedback must use the real imported count');
        same([], Harness::$renders, 'Successful imports do not render a second response');
    }

    function withUpload(string $csv, Closure $action): void
    {
        $handle = tmpfile();
        if ($handle === false) { throw new RuntimeException('Unable to allocate synthetic CSV fixture'); }
        $path = stream_get_meta_data($handle)['uri'];
        try {
            fwrite($handle, $csv);
            fflush($handle);
            Harness::$uploads[$path] = true;
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_FILES['csv'] = ['tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'name' => 'synthetic.csv'];
            $action();
        } finally {
            unset(Harness::$uploads[$path]);
            fclose($handle);
        }
        clearstatcache(true, $path);
        same(false, is_file($path), 'Temporary CSV fixtures must be removed after each case');
    }

    $passed = $failed = 0;
    $report = [];
    function check(string $name, Closure $action): void
    {
        global $passed, $failed, $report;
        Harness::reset();
        try { $action(); ++$passed; $report[] = 'PASS ' . $name; }
        catch (Throwable $error) { ++$failed; $report[] = 'FAIL ' . $name . ': ' . $error->getMessage(); }
    }

    check('GET displays the selected import form without processing an upload', static function (): void {
        controller()->import(7);
        same([], response()['errors'], 'Fresh forms have no CSV error');
        same([['deck', 7, 17]], Harness::$store->calls, 'Read only the selected authenticated deck');
        same([], Harness::$store->imports, 'GET must not import rows');
    });

    check('two-column CSV trims fields and ignores blank records', static function (): void {
        withUpload("question,answer\r\n  Question  ,  Answer  \r\n\r\n", static function (): void {
            imported([['question' => 'Question', 'answer' => 'Answer', 'explanation' => '']]);
        });
    });

    check('BOM headers and quoted commas, newlines and escaped quotes are preserved', static function (): void {
        withUpload("\xEF\xBB\xBF Question , Answer , Explanation \r\n\"What, exactly?\",\"Line one\nLine two\",\"A \"\"quoted\"\" note\"\r\n", static function (): void {
            imported([['question' => 'What, exactly?', 'answer' => "Line one\nLine two", 'explanation' => 'A "quoted" note']]);
        });
    });

    check('unsupported headers and empty content return field feedback without writes', static function (): void {
        foreach (["front,back\nQuestion,Answer\n", "question,answer,extra\nQuestion,Answer,Note\n", "question,answer\n", "\n"] as $csv) {
            Harness::reset();
            withUpload($csv, static function (): void { controller()->import(7); rejected(); });
        }
    });

    check('a later invalid record rejects the whole CSV instead of importing a prefix', static function (): void {
        $valid = "question,answer\nFirst question,First answer\n";
        foreach (["Question,Answer,Extra\n", "Question,\n", "Question,Null\0byte\n", "Question,\xC3\x28\n", str_repeat('Q', 2001) . ",Answer\n"] as $invalid) {
            Harness::reset();
            withUpload($valid . $invalid, static function (): void {
                controller()->import(7);
                same(true, str_starts_with(rejected(), 'CSV record 3'), 'Errors identify the invalid CSV record');
            });
        }
    });

    check('500 records import and 501 records are rejected without partial writes', static function (): void {
        foreach ([500, 501] as $count) {
            Harness::reset();
            withUpload("question,answer\n" . str_repeat("Question,Answer\n", $count), static function () use ($count): void {
                if ($count === 500) {
                    imported(array_fill(0, $count, ['question' => 'Question', 'answer' => 'Answer', 'explanation' => '']));
                } else {
                    controller()->import(7);
                    same('Import at most 500 flashcards per file.', rejected(), 'Explain the record limit');
                }
            });
        }
    });

    check('missing, failed and non-upload fixtures never reach the parser or persistence', static function (): void {
        foreach ([null, ['error' => UPLOAD_ERR_INI_SIZE], ['error' => UPLOAD_ERR_OK, 'tmp_name' => []],
            ['error' => UPLOAD_ERR_OK, 'tmp_name' => 'unregistered-synthetic-file']] as $upload) {
            Harness::reset();
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_FILES['csv'] = $upload;
            controller()->import(7);
            same('Choose a valid CSV file to upload (maximum 1 MB).', rejected(), 'Explain upload requirements');
        }
    });

    check('zero-byte and oversized uploads are rejected before parsing', static function (): void {
        foreach (['', str_repeat(' ', 1_048_577)] as $csv) {
            Harness::reset();
            withUpload($csv, static function (): void {
                controller()->import(7);
                same('Use a nonempty CSV file of at most 1 MB.', rejected(), 'Explain the upload size limit');
            });
        }
    });

    check('an unavailable deck stops processing before any import', static function (): void {
        Harness::$store->available = false;
        withUpload("question,answer\nQuestion,Answer\n", static function (): void {
            try {
                controller()->import(7);
                throw new RuntimeException('Unavailable deck must stop processing');
            } catch (AbortSignal $signal) { same(404, $signal->getCode(), 'An unavailable deck has a not-found response'); }
            same([], Harness::$store->imports, 'No rows can be imported into an unavailable deck');
            same([], Harness::$renders, 'The unavailable deck must not render an import form');
        });
    });

    // Keep these checks independent of database, provisioning, bootstrap and private configuration.
    foreach (get_included_files() as $included) {
        $relative = str_replace('\\', '/', $included);
        if (preg_match('~/(?:app/(?:bootstrap|config(?:\.local)?)\.php|app/(?:models/Store|services/LocalInstaller|core/Database)\.php)$~', $relative)) {
            ++$failed;
            $report[] = 'FAIL unexpected application dependency included';
        }
    }
    same([], Harness::$uploads, 'No synthetic uploads may remain registered');

    echo implode(PHP_EOL, $report) . PHP_EOL;
    echo $passed . ' passed, ' . $failed . ' failed.' . PHP_EOL;
    exit($failed === 0 ? 0 : 1);
}
