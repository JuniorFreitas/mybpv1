<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Conteúdo gravado por usuários só vira HTML na tela depois de passar por `htmlSeguro` (XSS armazenado). */
class HtmlExibidoSemRiscoTest extends TestCase
{
    public function test_todo_v_html_passa_por_html_seguro(): void
    {
        $pasta = dirname(__DIR__, 3).'/resources/js';
        $soltos = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, RecursiveDirectoryIterator::SKIP_DOTS)) as $arquivo) {
            if ($arquivo->getExtension() !== 'vue') {
                continue;
            }
            preg_match_all('/v-html="(?!htmlSeguro\()[^"]*"/', (string) file_get_contents($arquivo->getPathname()), $achados);
            foreach ($achados[0] as $trecho) {
                $soltos[] = substr($arquivo->getPathname(), strlen($pasta) + 1).': '.$trecho;
            }
        }

        $this->assertSame([], $soltos, 'Use v-html="htmlSeguro(...)" (resources/js/utils/htmlSeguro.js).');
    }
}
