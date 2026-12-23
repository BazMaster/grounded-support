<?php

declare(strict_types=1);

namespace App\Knowledge;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Reads a Markdown file and splits it at "##" headings.
 * One section is one topic, so it is also a good size for search and for a citation.
 */
final class MarkdownReader
{
    /** Five sections of this size, the instructions and the answer fit into the model's 4096 tokens. */
    private const int MAX_SECTION_LENGTH = 2_000;

    public function read(string $slug, string $markdown): SourceDocument
    {
        $markdown = str_replace("\r\n", "\n", $markdown);

        if (preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $markdown, $parts) !== 1) {
            throw new InvalidArgumentException("Document {$slug} has no front matter with a title.");
        }

        $meta = $this->frontMatter($parts[1]);
        $title = $meta['title'] ?? throw new InvalidArgumentException("Document {$slug} has no title.");

        return new SourceDocument($slug, $title, $meta['note'] ?? null, $this->sections($slug, $parts[2]));
    }

    /** @return array<string, string> */
    private function frontMatter(string $lines): array
    {
        $meta = [];

        foreach (explode("\n", $lines) as $line) {
            [$name, $value] = array_pad(explode(':', $line, 2), 2, '');
            $meta[trim($name)] = trim($value);
        }

        return $meta;
    }

    /** @return list<Section> */
    private function sections(string $slug, string $body): array
    {
        $sections = [];
        $chunks = preg_split('/^## /m', $body) ?: [];

        foreach ($chunks as $index => $chunk) {
            // Text before the first heading belongs to a section called "Overview".
            [$heading, $content] = $index === 0 ? ['Overview', $chunk] : array_pad(explode("\n", $chunk, 2), 2, '');
            $content = trim((string) preg_replace('/\s+/', ' ', $content));

            if ($content === '') {
                continue;
            }

            if (mb_strlen($content) > self::MAX_SECTION_LENGTH) {
                throw new InvalidArgumentException("The section \"{$heading}\" in {$slug} is too long. Split it with ## headings.");
            }

            $key = $slug.'#'.Str::slug($heading);

            if (isset($sections[$key])) {
                throw new InvalidArgumentException("Document {$slug} has two sections with the key {$key}.");
            }

            $sections[$key] = new Section($key, trim($heading), $content);
        }

        return array_values($sections);
    }
}
