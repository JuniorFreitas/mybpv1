# Foto 3x4 some após buscar/atualizar

O CSS deixa `img.colab-foto-3x4` com `opacity: 0` até `_foto3x4Ready`. O `@load` marca o ready.

Data URL e cache do browser deixam a miniatura `complete` antes do Vue montar o listener. Sem `@load`, a foto existe e fica invisível, com spinner.

`marcarFoto3x4ThumbSeCompleta` no `:ref` do img cobre esse caso. Processo, Histórico e Carteira/Etiquetas usam o mesmo helper.

Arquivo ausente no S3 cai no `@error` e vira avatar vazio; isso é dado, não o ready da listagem.

Teste: `tests/js/foto3x4Thumb.test.mjs`.
