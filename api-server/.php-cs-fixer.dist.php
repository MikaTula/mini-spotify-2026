<?php

    declare(strict_types=1);

    use PhpCsFixer\Config;
    use PhpCsFixer\Finder;
    use PhpCsFixer\Fixer\FixerInterface;
    use PhpCsFixer\FixerDefinition\CodeSample;
    use PhpCsFixer\FixerDefinition\FixerDefinition;
    use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
    use PhpCsFixer\Tokenizer\Tokens;

    final class BaseIndentFixer implements FixerInterface
    {
        public function getName(): string
        {
            return 'MiniSpotify/base_indent';
        }

        public function getPriority(): int
        {
            return -101;
        }

        public function isCandidate(Tokens $tokens): bool
        {
            return true;
        }

        public function isRisky(): bool
        {
            return false;
        }

        public function supports(SplFileInfo $file): bool
        {
            return true;
        }

        public function getDefinition(): FixerDefinitionInterface
        {
            return new FixerDefinition(
                'Сдвигает тело файла на 4 пробела. Строка с <?php остаётся у левого края.',
                [new CodeSample("<?php\ndeclare(strict_types=1);\n")],
            );
        }

        public function fix(SplFileInfo $file, Tokens $tokens): void
        {
            $code = $tokens->generateCode();
            $ending = str_contains($code, "\r\n") ? "\r\n" : "\n";
            $lines = preg_split('/\R/', $code);
            $shift = '    ';
            $needsShift = false;

            foreach ($lines as $number => $line) {
                if (0 === $number || '' === trim($line)) {
                    continue;
                }
                if (!str_starts_with($line, $shift)) {
                    $needsShift = true;

                    break;
                }
            }

            if (!$needsShift) {
                return;
            }

            foreach ($lines as $number => $line) {
                if (0 === $number || '' === trim($line)) {
                    $lines[$number] = rtrim($line);

                    continue;
                }
                $lines[$number] = $shift . $line;
            }

            $tokens->setCode(implode($ending, $lines));
        }
    }

    $finder = Finder::create()
            ->in(__DIR__)
            ->exclude('vendor')
            ->ignoreVCS(true);

    return (new Config())
            ->registerCustomFixers([new BaseIndentFixer()])
            ->setRules([
                '@PER-CS'                 => true,
                'array_syntax'            => ['syntax' => 'short'],
                'MiniSpotify/base_indent' => true,
            ])
            ->setFinder($finder);
