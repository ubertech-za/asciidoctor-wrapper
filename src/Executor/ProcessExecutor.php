<?php

declare(strict_types=1);

namespace UbertechZa\AsciidoctorWrapper\Executor;

use UbertechZa\AsciidoctorWrapper\Contracts\ExecutorInterface;

class ProcessExecutor implements ExecutorInterface
{
    public function execute(string $command, array $args): array
    {
        $fullCommand = $this->buildCommand($command, $args);
        
        // Debug output if environment variable is set
        if (getenv('ASCIIDOCTOR_DEBUG_COMMANDS') === 'true') {
            error_log("🔧 Executing command: {$fullCommand}");
        }
        
        $descriptors = [
            0 => ['pipe', 'r'],  // stdin
            1 => ['pipe', 'w'],  // stdout
            2 => ['pipe', 'w'],  // stderr
        ];

        $process = proc_open($fullCommand, $descriptors, $pipes);

        if (!is_resource($process)) {
            return [
                'success' => false,
                'output' => '',
                'error' => 'Failed to start process',
                'exit_code' => -1,
            ];
        }

        // Close stdin
        fclose($pipes[0]);

        // Read stdout and stderr
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        return [
            'success' => $exitCode === 0,
            'output' => $output,
            'error' => $error,
            'exit_code' => $exitCode,
        ];
    }

    public function isExecutableAvailable(string $executable): bool
    {
        $command = PHP_OS_FAMILY === 'Windows' 
            ? "where {$executable}" 
            : "which {$executable}";

        $result = $this->execute($command, []);
        
        return $result['success'];
    }

    private function buildCommand(string $command, array $args): string
    {
        $escapedArgs = array_map('escapeshellarg', $args);
        return $command . ' ' . implode(' ', $escapedArgs);
    }
}