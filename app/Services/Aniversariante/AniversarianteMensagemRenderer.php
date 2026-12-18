<?php

namespace App\Services\Aniversariante;

class AniversarianteMensagemRenderer
{
    protected array $allowedTags = [
        'p',
        'br',
        'strong',
        'b',
        'em',
        'i',
        'u',
        'ul',
        'ol',
        'li',
        'div',
        'span',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'hr',
    ];

    public function render(string $html, array $dados): string
    {
        $sanitized = $this->sanitize($html);

        return preg_replace_callback('/{{\s*([a-zA-Z0-9_.]+)\s*}}/', function ($matches) use ($dados) {
            $path = $matches[1] ?? '';
            $value = data_get($dados, $path);
            if ($value === null) {
                return '';
            }

            return is_scalar($value)
                ? htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                : '';
        }, $sanitized);
    }

    protected function sanitize(string $html): string
    {
        $allowed = '';
        foreach ($this->allowedTags as $tag) {
            $allowed .= "<{$tag}>";
        }

        $stripped = strip_tags($html, $allowed);

        return preg_replace_callback(
            '/<([a-z0-9]+)(?:[\s\/][^>]*)?>/i',
            function (array $matches): string {
                $tag = strtolower($matches[1]);

                return in_array($tag, $this->allowedTags, true) ? "<{$tag}>" : '';
            },
            $stripped
        ) ?? $stripped;
    }
}
