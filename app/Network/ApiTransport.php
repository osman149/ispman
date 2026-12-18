<?php
declare(strict_types=1);

namespace App\Network;

/**
 * RouterOS API sentence encoder/decoder.
 *
 * Encodes/decodes RouterOS API sentences (sequences of words).
 * Each word is length-prefixed: 1 byte for 0-255, or 0x80|0x80|0x80|0x80|4-byte big-endian for >255.
 * Handles !re / !done / !trap / !fatal response tags.
 */
final class ApiTransport
{
    public const TAG_RE    = '!re';
    public const TAG_DONE  = '!done';
    public const TAG_TRAP  = '!trap';
    public const TAG_FATAL = '!fatal';

    /** Encode a sentence (array of words) into RouterOS API wire bytes. */
    public static function encodeSentence(array $words): string
    {
        $out = '';
        foreach ($words as $word) {
            $out .= self::encodeWord((string) $word);
        }
        $out .= chr(0); // zero-length word terminates the sentence
        return $out;
    }

    /** Encode a single word with RouterOS length prefix. */
    public static function encodeWord(string $word): string
    {
        $len = strlen($word);
        if ($len <= 0x7F) {
            return chr($len) . $word;
        }
        if ($len <= 0x3FFF) {
            return chr(0x80 | ($len >> 8)) . chr($len & 0xFF) . $word;
        }
        if ($len <= 0x1FFFFF) {
            return chr(0xC0 | ($len >> 16)) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF) . $word;
        }
        if ($len <= 0xFFFFFFF) {
            return chr(0xE0 | ($len >> 24)) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF) . $word;
        }
        // 4-byte length prefix for very long words
        return chr(0xF0) . chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF) . $word;
    }

    /**
     * Decode all complete sentences from the wire buffer.
     * Returns [sentences, remainingBuffer]. Each sentence is an array of words.
     */
    public static function decodeSentences(string $buffer): array
    {
        $sentences = [];
        $pos = 0;
        $len = strlen($buffer);

        while ($pos < $len) {
            // Read words until zero-length terminator
            $words = [];
            $complete = false;

            while ($pos < $len) {
                $wordLen = self::readWordLength($buffer, $pos, $consumed);
                if ($consumed === null) {
                    break; // incomplete length prefix, wait for more data
                }
                $pos += $consumed;

                if ($wordLen === 0) {
                    $complete = true;
                    break; // zero-length word ends sentence
                }

                if ($pos + $wordLen > $len) {
                    break; // incomplete word body, wait for more data
                }
                $words[] = substr($buffer, $pos, $wordLen);
                $pos += $wordLen;
            }

            if (!$complete) {
                break; // wait for more data
            }

            if ($words !== []) {
                $sentences[] = $words;
            }
        }

        return [$sentences, substr($buffer, $pos)];
    }

    /** Read a word length from buffer at $pos. Returns [length, bytesConsumed] or [0, null] if incomplete. */
    private static function readWordLength(string $buffer, int $pos, &$consumed): array
    {
        if ($pos >= strlen($buffer)) {
            return [0, null];
        }
        $b = ord($buffer[$pos]);
        if ($b < 0x80) {
            return [$b, 1];
        }
        if (($b & 0xC0) === 0x80) {
            if ($pos + 1 >= strlen($buffer)) {
                return [0, null];
            }
            return [(($b & 0x3F) << 8) | ord($buffer[$pos + 1]), 2];
        }
        if (($b & 0xE0) === 0xC0) {
            if ($pos + 2 >= strlen($buffer)) {
                return [0, null];
            }
            return [(($b & 0x1F) << 16) | (ord($buffer[$pos + 1]) << 8) | ord($buffer[$pos + 2]), 3];
        }
        if (($b & 0xF0) === 0xE0) {
            if ($pos + 3 >= strlen($buffer)) {
                return [0, null];
            }
            return [(($b & 0x0F) << 24) | (ord($buffer[$pos + 1]) << 16) | (ord($buffer[$pos + 2]) << 8) | ord($buffer[$pos + 3]), 4];
        }
        if ($b === 0xF0) {
            if ($pos + 4 >= strlen($buffer)) {
                return [0, null];
            }
            return [(ord($buffer[$pos + 1]) << 24) | (ord($buffer[$pos + 2]) << 16) | (ord($buffer[$pos + 3]) << 8) | ord($buffer[$pos + 4]), 5];
        }
        return [0, null]; // invalid
    }

    /**
     * Parse a sentence (array of words) into [tag, attributes].
     * tag is the first word if it starts with '!', otherwise null.
     * attributes are key=>value pairs parsed from words starting with '='.
     */
    public static function parseSentence(array $words): array
    {
        $tag = null;
        $attrs = [];
        foreach ($words as $w) {
            if ($w === '' || $w[0] === '!') {
                $tag = $w;
                continue;
            }
            if ($w[0] === '=' && strlen($w) > 1) {
                $eq = strpos($w, '=');
                if ($eq !== false) {
                    $attrs[substr($w, 1, $eq - 1)] = substr($w, $eq + 1);
                } else {
                    $attrs[substr($w, 1)] = '';
                }
            }
        }
        return [$tag, $attrs];
    }

    /** Build a RouterOS API command sentence from a path and attributes. */
    public static function command(string $path, array $attrs = [], ?string $tag = null): array
    {
        $words = [];
        if ($tag !== null) {
            $words[] = '.tag=' . $tag;
        }
        $words[] = $path;
        foreach ($attrs as $k => $v) {
            $words[] = '=' . $k . '=' . $v;
        }
        return $words;
    }

    /** Add a query filter (where clause) to command words. */
    public static function query(array $filters): array
    {
        $words = [];
        foreach ($filters as $k => $v) {
            $words[] = '?' . $k . '=' . $v;
        }
        return $words;
    }
}
