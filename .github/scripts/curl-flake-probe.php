<?php declare(strict_types=1);

// Usage: php curl-flake-probe.php <worker-id> <stop-file> <max-seconds>
// Mirrors ext/curl/tests/server.inc, alternating the bind host, and dumps diagnostics on every failed request.

[, $worker, $stopFile, $maxSeconds] = $argv + [null, '0', '/nonexistent', '600'];
$deadline = time() + (int) $maxSeconds;
$php = getenv('TEST_PHP_EXECUTABLE') ?: PHP_BINARY;
$docRoot = realpath(__DIR__ . '/../../ext/curl/tests');
$logDir = sys_get_temp_dir() . "/curl-flake-$worker";
@mkdir($logDir);

function out(string $msg): void {
    global $worker;
    fwrite(STDOUT, "[w$worker " . date('H:i:s') . "] $msg\n");
}

function listeners(int $port): string {
    return trim((string) shell_exec("sockstat -l -P tcp -p $port 2>&1; netstat -an -p tcp 2>/dev/null | grep '\\.$port '"));
}

function start_server(string $bind, string $log): array {
    global $php, $docRoot;
    $cmd = [$php, '-t', $docRoot, '-n', '-S', "$bind:0", 'responder/get.inc'];
    $handle = proc_open($cmd, [0 => STDIN, 1 => ['file', '/dev/null', 'w'], 2 => ['file', $log, 'w']], $pipes, $docRoot, null, ['suppress_errors' => true]);
    $bound = null;
    for ($i = 0; $i < 150 && $bound === null; $i++) {
        usleep(20000);
        if (preg_match('@Development Server \(https?://(.*?:\d+)\) started@', (string) file_get_contents($log), $m)) {
            $bound = $m[1];
        }
    }
    if ($bound === null) {
        return [$handle, null, 'no startup message'];
    }
    for ($i = 0; $i < 150; $i++) {
        if ($fp = @fsockopen("tcp://$bound")) {
            fclose($fp);
            return [$handle, $bound, null];
        }
        usleep(20000);
    }
    return [$handle, $bound, 'readiness connect failed'];
}

function stop_server($handle): void {
    proc_terminate($handle);
    for ($i = 0; $i < 150 && proc_get_status($handle)['running']; $i++) {
        usleep(20000);
    }
    proc_close($handle);
}

$requests = [
    'get' => fn($ch, $h) => curl_setopt($ch, CURLOPT_URL, "http://$h/get.inc?test=getpost&get_param=Hello%20World"),
    'post' => function ($ch, $h) {
        curl_setopt($ch, CURLOPT_URL, "http://$h/get.inc?test=getpost&get_param=Hello%20World");
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'Hello=World&Foo=Bar&Person=John%20Doe');
    },
    'multipart' => function ($ch, $h) {
        curl_setopt($ch, CURLOPT_URL, "http://$h/get.inc?test=string_file");
        curl_setopt($ch, CURLOPT_POSTFIELDS, ['file' => new CURLStringFile("test\0test", 'foo.txt', 'text/plain')]);
    },
];
$expect = ['get' => '"getpost"', 'post' => 'John Doe', 'multipart' => 'foo.txt|text/plain|'];

$stats = [];
$batch = 0;
while (!file_exists($stopFile) && time() < $deadline) {
    $bind = $batch++ % 2 ? '127.0.0.1' : 'localhost';
    $stats[$bind] ??= ['batches' => 0, 'requests' => 0, 'fail' => [], 'start_fail' => 0];
    $stats[$bind]['batches']++;
    $log = "$logDir/server.log";
    [$handle, $hostPort, $startErr] = start_server($bind, $log);
    if ($startErr !== null) {
        $stats[$bind]['start_fail']++;
        out("START FAILURE bind=$bind: $startErr\n" . file_get_contents($log));
        stop_server($handle);
        continue;
    }
    if ($batch <= 2) {
        out("bind=$bind reported=$hostPort listeners:\n" . listeners((int) substr(strrchr($hostPort, ':'), 1)));
    }

    // One handle per batch, like most tests.
    $ch = curl_init();
    foreach (range(0, 8) as $i) {
        $kind = array_keys($requests)[$i % 3];
        curl_reset($ch);
        $verbose = tmpfile();
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_VERBOSE => true, CURLOPT_STDERR => $verbose]);
        $requests[$kind]($ch, $hostPort);
        $body = curl_exec($ch);
        $stats[$bind]['requests']++;
        if ($body !== false && str_contains($body, $expect[$kind])) {
            fclose($verbose);
            continue;
        }
        $key = $body === false ? curl_errno($ch) . ' ' . curl_error($ch) : 'bad body';
        $stats[$bind]['fail'][$key] = ($stats[$bind]['fail'][$key] ?? 0) + 1;
        $info = curl_getinfo($ch);
        rewind($verbose);
        $port = (int) substr(strrchr($hostPort, ':'), 1);
        out(sprintf(
            "FAILURE bind=%s host=%s req#%d %s: %s\n  primary=%s:%d local_port=%d http_code=%d size=%d connect=%.4f total=%.4f server_running=%s\n  body=%s\n--- curl verbose ---\n%s--- listeners ---\n%s\n--- server log ---\n%s---",
            $bind, $hostPort, $i, $kind, $key,
            $info['primary_ip'], $info['primary_port'], $info['local_port'], $info['http_code'],
            $info['size_download'], $info['connect_time'], $info['total_time'],
            var_export(proc_get_status($handle)['running'], true),
            var_export($body === false ? false : substr($body, 0, 200), true),
            stream_get_contents($verbose), listeners($port), file_get_contents($log)
        ));
        fclose($verbose);
    }
    stop_server($handle);
}

out("SUMMARY " . json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
