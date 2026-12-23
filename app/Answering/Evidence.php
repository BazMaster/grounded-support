<?php

declare(strict_types=1);

namespace App\Answering;

use App\Ai\AnswerFormat;
use App\Models\Passage;
use App\Support\Text;

/**
 * The passages sent with one question, and the labels the model uses to cite them:
 * "2" for the second passage, or "2.1" for its first sentence.
 */
final readonly class Evidence
{
    /** @var array<int|string, array{Passage, string}> label => passage and the text behind the label */
    private array $sources;

    /** @param list<Passage> $passages */
    public function __construct(public array $passages, public AnswerFormat $format)
    {
        $sources = [];

        foreach ($passages as $index => $passage) {
            $number = $index + 1;

            if ($format === AnswerFormat::Quote) {
                $sources[(string) $number] = [$passage, $passage->content];

                continue;
            }

            foreach (Text::sentences($passage->content) as $position => $sentence) {
                $sources[$number.'.'.($position + 1)] = [$passage, $sentence];
            }
        }

        $this->sources = $sources;
    }

    /** @return list<string> */
    public function labels(): array
    {
        return array_map(strval(...), array_keys($this->sources));
    }

    /** @return array{Passage, string}|null */
    public function find(string $label): ?array
    {
        return $this->sources[$label] ?? null;
    }

    public function toPrompt(): string
    {
        $blocks = [];

        foreach ($this->passages as $index => $passage) {
            $number = $index + 1;
            $body = $this->format === AnswerFormat::Quote
                ? $passage->content
                : implode("\n", array_map(
                    fn (string $sentence, int $position): string => $number.'.'.($position + 1).' '.$sentence,
                    $sentences = Text::sentences($passage->content),
                    array_keys($sentences),
                ));

            $blocks[] = "[{$number}] {$passage->document->title} > {$passage->heading}\n{$body}";
        }

        return implode("\n\n", $blocks);
    }
}
