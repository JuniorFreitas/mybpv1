# MybpBoolCombobox — valor vazio

## Gotcha
- `modelValue` aceita `true`/`false`/`''`/`null` e `'sim'`/`'nao'`.
- Não declarar `Boolean` no `type`: Vue 3 converte `''` em `true` quando Boolean entra na união.
- Sintoma: combo aparece Sim com modelo vazio; `v-if` do pai não abre campos dependentes.

## Onde
- Wrapper: `resources/js/components/ui/MybpBoolCombobox.vue`
- Telas: recrutamento (`index.blade.php`) e `FormParecerRh.vue`
- Teste: `tests/js/mybpBoolCombobox.test.mjs`
