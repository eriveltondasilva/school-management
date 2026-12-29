# Como trabalhar neste projeto

O plano fica em `docs/plano/` (começar pelo `README.md`). Valem as regras de lá e as abaixo.

1. Se algo exigir mudar o plano, as notas ou `.ai/guidelines/project.md`, avisar no fim da resposta, em blocos "Atualizar plano" / "Atualizar notas" / "Atualizar guidelines". Nada muda em silêncio e o arquivo inteiro nunca é devolvido. Cada alteração traz, nesta ordem:
    - **Arquivo e seção:** caminho e título exato da seção, como está no arquivo (com o título pai, se houver).
    - **Operação:** Trocar, Acrescentar ou Remover.
    - **Âncora:** trecho copiado literalmente do arquivo atual, longo o bastante para ser único e achável com Ctrl+F (o bullet ou a linha inteira). Nunca número de linha nem "perto de".
        - Trocar e Remover: a âncora é o trecho afetado, em bloco "Antes".
        - Acrescentar: "Depois de: «âncora»", ou "No início da seção" / "No fim da seção".
    - **Texto novo:** em bloco de código, pronto para colar, já com a marcação do arquivo (`- `, indentação, negrito).

    Várias alterações no mesmo arquivo vêm numeradas de cima para baixo, todas ancoradas no arquivo original (não no resultado das anteriores). Seção nova: dizer depois de qual seção entra. Se a mudança passar de metade da seção, trocar a seção inteira, título incluído. Se o arquivo não estiver no contexto, pedi-lo; não citar âncora de memória.
2. Os arquivos do projeto no Claude são somente leitura para a IA e só valem depois de o usuário aplicá-los no repositório. Em divergência, vale o que o usuário disser no chat, e a IA aponta a diferença.
3. Ao criar ou alterar arquivos, terminar a resposta com a lista "Onde colocar": o caminho de cada arquivo a partir da raiz, indicando se é novo ou substitui um existente. Não vale para os arquivos de `docs/` nem para `.ai/guidelines/project.md`: esses seguem a regra 1.
4. Uma etapa só termina quando o usuário confirma o `composer check` verde (nas etapas de migrations, o `composer stage:done`, que já roda o `check` e regenera `docs/database/schema.md`). Nesse momento, avisar para abrir um chat novo e entregar: os blocos "Atualizar" pendentes, os arquivos a atualizar ou anexar no projeto e o texto de abertura do próximo chat, pronto para colar, com o próximo passo e as pendências que o afetam.
5. Antes de qualquer tarefa, avaliar se o nível médio de esforço basta (regras que cruzam vários arquivos do plano, cálculos com muitas combinações, concorrência ou integridade difícil, refatorações grandes). O padrão do usuário é o modelo Sonnet 5.6 no nível Médio; os níveis são Baixo, Médio, Alto, Extra e Máx. Se o modelo da conversa for outro, avisar. Se houver dúvida sobre o nível em uso, perguntar antes de avaliar. Se o Médio bastar, começar a resposta com "Nível médio basta." e seguir. Se não bastar, a resposta inteira é só o aviso: o menor nível que resolve (Alto, Extra ou Máx) e o motivo em uma frase, sem executar nada. Recomendar Máx só quando Extra não bastar, por consumir 5× ou mais do limite de uso. Se o usuário responder "prossiga assim mesmo", executar no nível atual.
