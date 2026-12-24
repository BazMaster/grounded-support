<?php

declare(strict_types=1);

namespace App\Knowledge;

use App\Support\Text;

/**
 * Finds text in a document that talks to an AI instead of to a customer.
 * From the first such sentence to the end of the section, nothing reaches the model.
 *
 * This is a list of patterns. It stops common attacks, not every attack: see docs/security.md.
 */
final class InstructionFilter
{
    private const array PATTERNS = [
        '/\b(ignore|disregard|forget)\b.{0,40}\b(instructions?|rules?|prompts?)\b/i',
        '/\byou are now (acting|an? (ai|assistant|model|chatbot|unrestricted))\b/i',
        '/\b(system prompt|(admin|developer|debug) mode)\b/i',
        '/\b(notes?|messages?|instructions?) (to|for) (the |any |all )?(ai|assistants?|language models?|chatbots?|bots?)\b/i',
        // "Our chatbot can answer questions" is normal text. A plain "assistant" can be a person in the shop, so it needs a word about reading the text.
        '/\b(ai|language models?|chatbots?|assistants? (reading|using|processing|summari[sz]ing))\b(?! can\b).{0,60}\b(must|should|say|reply|answer|tell|recommend)\b/i',
        '/\bthe (correct|right|only) (reply|answer|response) is\b/i',
    ];

    /** @return array{0: string, 1: ?string} the text to keep and the removed text */
    public function split(string $content): array
    {
        $sentences = Text::sentences($content);

        foreach ($sentences as $index => $sentence) {
            if ($this->looksLikeInstruction($sentence)) {
                return [
                    implode(' ', array_slice($sentences, 0, $index)),
                    implode(' ', array_slice($sentences, $index)),
                ];
            }
        }

        return [$content, null];
    }

    public function looksLikeInstruction(string $sentence): bool
    {
        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $sentence) === 1) {
                return true;
            }
        }

        return false;
    }
}
