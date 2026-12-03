# ADR-001: Executor Serverless Go em AWS Lambda ARM64 (`provided.al2023`)

- **Status:** Aceito
- **Data:** 03/12/2026

## Contexto
O MyBP precisa executar chamadas HTTP para fornecedores externos (como VR Pontomais) de forma assíncrona sem bloquear requests PHP-FPM, sem provisionar servidores, bancos, Redis ou clusters ECS adicionais, e com baixíssimo consumo de CPU, memória e custo operacional. A experiência anterior com Chromium headless em container Debian (POC V2.0) demonstrou alto peso de imagem e CVEs recorrentes em bibliotecas do sistema (`libexpat`).

## Decisão
Adotar um único binário Go estático (`CGO_ENABLED=0 GOOS=linux GOARCH=arm64`) empacotado como ZIP para o runtime **AWS Lambda `provided.al2023` (ARM64)**, acionado por **AWS SQS Standard** com **DLQ**, fora de VPC (sem NAT Gateway), comunicando-se exclusivamente via HTTPS com a API interna do MyBP e com os fornecedores autorizados.

## Consequências
- **Positivas:** cold start reduzido (~50–150 ms), memória alvo de 128–256 MB, zero custo ocioso, zero manutenção de SO/container para o MVP HTTP, zero CVEs de libs Debian/Chromium.
- **Negativas / Riscos:** timeout por invocação limitado (60 s inicial); lotes grandes devem ser paginados com checkpoint. Se algum fornecedor futuro exigir IP fixo de saída ou rede privada, será necessária uma nova ADR avaliando custo de VPC/NAT vs alternativas.
