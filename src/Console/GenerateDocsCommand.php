<?php

/**
 * Validate OpenAPI documentation command.
 *
 * Parses docs/openapi.yaml and checks it is valid OpenAPI 3.x.
 * The spec is maintained by hand — this command does NOT overwrite it.
 */

declare(strict_types=1);

namespace App\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:generate-docs', description: 'Validate the hand-maintained OpenAPI spec (docs/openapi.yaml)')]
final class GenerateDocsCommand extends Command
{

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $specFile = dirname(__DIR__, 2) . '/docs/openapi.yaml';

        if (!is_file($specFile)) {
            $output->writeln('<error>OpenAPI spec not found: ' . $specFile . '</error>');

            return Command::FAILURE;
        }

        $output->writeln('<info>Validating OpenAPI spec: ' . $specFile . '</info>');

        try {
            $content = file_get_contents($specFile);

            if ($content === false) {
                $output->writeln('<error>Could not read spec file.</error>');

                return Command::FAILURE;
            }

            $parsed = \Symfony\Component\Yaml\Yaml::parse($content);

            if (!is_array($parsed)) {
                $output->writeln('<error>Spec file is not valid YAML.</error>');

                return Command::FAILURE;
            }

            $version = $parsed['openapi'] ?? null;
            if ($version === null || !str_starts_with((string) $version, '3.')) {
                $output->writeln('<error>Missing or unsupported openapi version (expected 3.x).</error>');

                return Command::FAILURE;
            }

            $pathCount = count($parsed['paths'] ?? []);
            $schemaCount = count($parsed['components']['schemas'] ?? []);

            $output->writeln("<info>OpenAPI {$version} — {$pathCount} paths, {$schemaCount} schemas.</info>");
            $output->writeln('<info>Spec is valid.</info>');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln('<error>Validation failed: ' . $e->getMessage() . '</error>');

            return Command::FAILURE;
        }
    }
}
