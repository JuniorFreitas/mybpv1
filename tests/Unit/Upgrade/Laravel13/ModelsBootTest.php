<?php

namespace Tests\Unit\Upgrade\Laravel13;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;
use Throwable;

/**
 * Laravel 13 lança LogicException ao instanciar um model enquanto ele ainda
 * está em boot (ex.: `new static` ou `observe()` dentro de boot/boot{Trait}).
 */
class ModelsBootTest extends TestCase
{
    #[Test]
    public function todos_os_models_fazem_boot_sem_instanciacao_aninhada(): void
    {
        Model::clearBootedModels();

        $falhas = [];
        $total = 0;

        foreach ($this->classesDeModel() as $classe) {
            $total++;
            try {
                (new $classe())->getTable();
            } catch (Throwable $e) {
                $falhas[] = $classe . ': ' . get_class($e) . ' - ' . $e->getMessage();
            }
        }

        $this->assertGreaterThan(0, $total);
        $this->assertSame([], $falhas, implode("\n", $falhas));
    }

    /** @return list<class-string<Model>> */
    private function classesDeModel(): array
    {
        $classes = [];

        foreach (File::allFiles(app_path('Models')) as $arquivo) {
            $relativo = str_replace(['/', '.php'], ['\\', ''], $arquivo->getRelativePathname());
            $classe = 'App\\Models\\' . $relativo;

            if (!class_exists($classe)) {
                continue;
            }

            $reflexao = new ReflectionClass($classe);
            $construtor = $reflexao->getConstructor();

            if (
                $reflexao->isAbstract()
                || !$reflexao->isSubclassOf(Model::class)
                || ($construtor && $construtor->getNumberOfRequiredParameters() > 0)
            ) {
                continue;
            }

            $classes[] = $classe;
        }

        return $classes;
    }
}
