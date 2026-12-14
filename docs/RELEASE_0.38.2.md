# 0.38.2 — pacote de atualização do Gestão de Demandas

Novo pacote solicitado pelo usuário para reinstalação e conferência de versão. Contém as mesmas correções funcionais da [0.38.1](RELEASE_0.38.1.md), com identificação **0.38.2**. Sem novas regras de cálculo, alterações de permissões, schema ou exclusão automática de dados.

O ZIP passa a usar a data UTC do commit, com resolução de dois segundos do formato ZIP, em vez da data fixa 01/01/2020 usada em todos os pacotes anteriores. Isso conserva a reprodutibilidade e permite que a substituição apresente uma data nova ao PHP. Em teste isolado com OPcache e validação de timestamps habilitada, conteúdo substituído com data idêntica permaneceu antigo; ao mudar a data, o PHP passou a executar o novo conteúdo. Esse mecanismo pode contribuir para a divergência observada em produção, mas não comprova a configuração daquele servidor. OPcache sem validação de timestamps ainda pode exigir reinício do serviço PHP.

O pacote inclui o campo de horário Unix do ZIP para preservar o instante UTC na extração, independentemente do fuso do servidor, e metadados POSIX explícitos para gerar os mesmos bytes em Windows/Linux.

## Instalação resumida

1. Fazer backup do banco, documentos, plugin e configuração, incluindo `glpicrypt.key`.
2. Baixar `demandas-0.38.2.zip` e `demandas-0.38.2.sha256` desta release. Conferir o checksum antes de usar o ZIP.
3. Em manutenção, extrair e copiar o conteúdo da pasta `demandas/` para a pasta **efetivamente utilizada** pelo GLPI (`plugins/demandas` ou `marketplace/demandas`). Evitar `demandas/demandas` e preservar proprietário/permissões. Não desinstalar.
4. Renovar o OPcache do serviço PHP que atende o site, se necessário. Executar a atualização/ativação pelo mecanismo nativo do GLPI.
5. Confirmar **0.38.2** no painel e testar a manutenção das marcações existentes.

Se o botão de atualização não aparecer, a infraestrutura pode executar na raiz correta do GLPI, como usuário do serviço PHP:

```bash
php bin/console plugin:install --force --no-interaction --username='LOGIN_ADMIN_GLPI' demandas
php bin/console plugin:activate --no-interaction demandas
```

Substituir `LOGIN_ADMIN_GLPI` por um administrador existente no GLPI. Executar a ativação somente se a atualização terminar sem erros. A opção `--force` executa o instalador/atualizador nativo, sem desinstalar. Se a versão continuar antiga, conferir diretório/instância ativa e cache do PHP antes de liberar o acesso; um novo número de release não substitui esses passos.

## Comportamento preservado

- Edição/exclusão de marcações existentes autorizadas, inclusive sem nova vigência, com auditoria anterior/posterior.
- Administração de ponto respeita direitos atuais e entidades.
- Novas marcações continuam exigindo vigência aplicável a partir de 14/12/2026. A proteção contra alterar uma jornada que afetaria registros existentes continua ativa. O pacote não cadastra jornadas automaticamente.
- Calendário mostra o saldo de ausências sem marcações. Cálculos e saldos históricos mantidos.

Roteiro completo de manutenção do ponto: [0.38.1](RELEASE_0.38.1.md). Requisitos acumulados, backup e restauração: [0.38.0](RELEASE_0.38.0.md). Não alterar a versão diretamente no banco.
