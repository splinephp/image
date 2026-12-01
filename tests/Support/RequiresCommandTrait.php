<?php

namespace Spline\Image\Tests\Support;

use PHPUnit\Framework\Assert;

trait RequiresCommandTrait
{
    /**
     * @throws \ReflectionException
     */
    protected function checkCommandRequirements(): void
    {
        $reflection = new \ReflectionClass($this);

        foreach ($reflection->getAttributes(RequiresCommand::class) as $attr) {
            $this->checkCommands($attr->newInstance()->commands, $attr->newInstance()->message);
        }

        if (property_exists($this, 'testName') && $this->testName) {
            $method = new \ReflectionMethod($this, $this->testName);
            foreach ($method->getAttributes(RequiresCommand::class) as $attr) {
                $this->checkCommands($attr->newInstance()->commands, $attr->newInstance()->message);
            }
        }
    }

    /**
     * @param list<string> $commands
     */
    private function checkCommands(array $commands, ?string $message): void
    {
        foreach ($commands as $command) {
            $exists = trim((string) shell_exec(sprintf('command -v %s', escapeshellarg($command))));
            if (empty($exists)) {
                Assert::markTestSkipped(
                    $message ?? sprintf('The required command "%s" is not available in PATH.', $command)
                );
            }
        }
    }
}
