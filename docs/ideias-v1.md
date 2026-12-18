# Ideias candidatas para a v1

Funcionalidades avaliadas que **não fazem parte do plano**. Nada aqui é decisão fechada: cada item só sobe para `docs/plano/` depois de confirmado com a escola piloto e de ter o escopo definido. Regras de manutenção: `docs/plano/README.md`.

Ordem = prioridade sugerida (exigência legal, frequência de uso e reaproveitamento do que o plano já tem).

## 1. Alerta de infrequência

- **O quê:** acompanha as faltas de cada aluno, avisa antes e depois do limite de notificação ao Conselho Tutelar e registra quando e como o admin notificou.
- **Por quê:** a LDB (art. 12, VIII) manda notificar o Conselho Tutelar sobre faltas acima de 30% do percentual permitido. O inciso foi alterado de novo em 2025 (Lei 15.231): conferir o texto vigente e a orientação da rede de ensino local antes de implementar.
- **Depende de:** `attendances` (etapa 8). O registro da notificação pede tabela nova; a emissão entra na auditoria (etapa 10).

## 2. Registro de conteúdo ministrado

- **O quê:** junto da chamada, o professor anota o que trabalhou na aula. Forma o diário de classe e deixa a coordenação acompanhar o andamento das turmas.
- **Depende de:** o modelo se liga à chamada, então decidir **antes da etapa 8** (por aula e por dia, conforme o `attendance_mode`).

## 3. Declarações em PDF

- **O quê:** declarações de matrícula, frequência e transferência, com assinantes e código de verificação.
- **Depende de:** `enrollments` (etapa 6) e `issued_documents` (etapa 10), com novos tipos de documento.

## 4. Pendências de cadastro

- **O quê:** painel com o que falta em cada aluno (responsável, telefone, dados exigidos no histórico), para não descobrir o problema na hora de emitir o documento.
- **Depende de:** `students`, `guardians` e `enrollments` (etapa 6). Sem tabela nova, é consulta calculada.

## 5. Importação de alunos por CSV

- **O quê:** a escola envia a planilha, o sistema valida, mostra os erros e só então grava.
- **Atenção:** CPF duplicado (`cpf_hash`), campos com cast `encrypted` e arquivo em disco privado.
- **Depende de:** etapa 6. Decisiva para a implantação.

## 6. Rematrícula em lote

- **O quê:** no fim do ano, o admin escolhe a turma, o sistema sugere o destino pelo resultado (aprovado avança, reprovado permanece) e ele confirma. Aprovados do 9º ano encerram o ciclo.
- **Depende de:** `outcome` das matrículas (etapa 9) e turmas do ano seguinte já criadas.

## 7. Mapa de notas e baixo desempenho

- **O quê:** tabela alunos × disciplinas por período, destacando quem está abaixo da média. Serve para intervir durante o período e para revisar antes do fechamento.
- **Depende de:** `assessment_results` (etapa 8) e do `PeriodAverageCalculator`, que já é o cálculo único do plano.

## Logo depois

- **Ata de resultados finais:** PDF por turma, gerado do fechamento. Sobe de prioridade se a rede de ensino da escola exigir. Confirmar o formato.

## Para depois da v1

- Ocorrências disciplinares.
- Comunicados aos responsáveis.
- Necessidades de educação especial (dado sensível: exige base legal, acesso restrito e criptografia).
- Autorizados a buscar o aluno.
- Alertas de saúde essenciais (alergias e medicação; dado sensível, mesmos cuidados).
- Checklist de documentos do aluno.
- Lista de chamada e relação de alunos imprimíveis.
