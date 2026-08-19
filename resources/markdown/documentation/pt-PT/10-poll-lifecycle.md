---
title: O ciclo de vida de uma votação
section: Conduzir uma votação
summary: As seis fases, todas as formas de passar de uma para outra, e o que acontece quando o relógio atrasa.
---

Uma votação está sempre em exatamente uma de seis fases.

| Fase | O que significa |
| --- | --- |
| **Rascunho** | Só o organizador a vê. Nada foi anunciado. |
| **Recolha de opções** | Publicada. Estão a ser reunidas opções. A votação ainda não começou. |
| **Votação** | Estão a ser registados boletins. As opções estão fixas. Os resultados estão ocultos. |
| **Encerrada** | A votação terminou. O resultado existe mas ninguém o consegue ver. |
| **Resultados publicados** | O resultado é definitivo e visível para todos os que podem ver a votação. |
| **Cancelada** | Encerrada em definitivo. Os boletins já registados são preservados. |

```
Rascunho ──publicar──▶ Recolha de opções ──▶ Votação ──▶ Encerrada ──▶ Resultados publicados
   │                          │                  │           │                  │
   └──────────────────────────┴──────────────────┴───────────┘                  │
                            cancelar                                            │
                                                Encerrada ◀──retirar────────────┘
```

## Transições automáticas

Dado um calendário, a votação avança por si:

- **Recolha de opções → votação** quando a janela de votação abre, *desde que a votação tenha pelo menos
  duas opções*.
- **Votação → encerrada** quando a janela de votação fecha.
- **Encerrada → resultados publicados** se a votação publicar automaticamente.

Um rascunho nunca avança por si — espera por uma publicação explícita. Uma votação cancelada também não.

## Transições manuais

O organizador pode sempre agir manualmente, a partir da página de gestão da votação. Todas as ações são
confirmadas primeiro, e apenas as que fazem sentido na fase atual são oferecidas.

| Ação | Efeito |
| --- | --- |
| **Publicar votação** | Rascunho → recolha de opções |
| **Começar a recolher opções agora** | Antecipa para agora a abertura da recolha |
| **Encerrar a recolha de opções agora** | Antecipa para agora o fecho da recolha |
| **Começar a votação agora** | Recolha de opções → votação; exige pelo menos duas opções |
| **Encerrar a votação agora** | Votação → encerrada |
| **Publicar resultados** | Encerrada → resultados publicados |
| **Retirar resultados** | Resultados publicados → encerrada, e desativa a publicação automática |
| **Cancelar votação** | Encerra a votação em definitivo, preservando todos os boletins |

## Garantias em cada transição

1. **Autorizada.** Apenas o organizador, e apenas com endereço de email confirmado.
2. **Válida.** Verificada contra uma tabela de movimentos permitidos. Não se pode publicar resultados de um
   rascunho.
3. **Transacional.** Estado, datas e o registo de auditoria são escritos em conjunto ou não são escritos.
4. **Idempotente.** Repetir uma transição que já ocorreu não altera nada e nada é registado, pelo que um
   formulário submetido duas vezes é inofensivo.
5. **Serializada.** A linha da votação é bloqueada, pelo que um organizador a clicar «encerrar a votação» no
   mesmo momento em que a votação se encerra sozinha não consegue produzir dois encerramentos.
6. **Auditada.** Cada transição é registada com quem a fez e em que a votação se tornou.
7. **Anunciada.** A notificação correspondente é enviada depois de a alteração ser confirmada, nunca antes.

## As datas do calendário só se movem para trás

«Começar a votação agora» define a abertura da votação para agora — mas apenas se estivesse no futuro. Uma
data que já passou fica intacta.

Esta única regra é o que torna intercambiáveis os caminhos manual e automático. Aplicar uma transição que
estava prevista para ontem não reescreve a data de ontem para agora, pelo que o registo permanece verdadeiro.

## Editar o calendário de uma votação a decorrer

A regra acima rege as *transições*. Editar o calendário é o sentido contrário, e é intencional: a fase de
uma votação decorre das suas quatro datas, pelo que alterar uma é a forma de o organizador levar a votação
de volta a uma fase que já encerrou.

- Mover o **fecho da recolha de opções** para o futuro reabre a recolha.
- Mover o **fecho da votação** para o futuro faz uma votação terminada regressar à fase de votação, com os
  boletins já submetidos intactos.
- Mover a **abertura da votação** para o futuro leva a votação até à recolha de opções — e **os boletins já
  submetidos são eliminados**, porque reabrir a recolha significa que a lista que esses boletins ordenaram
  está prestes a mudar.

Nada é escrito antes de confirmar. Ao carregar em «Guardar configuração» numa alteração que mova a votação,
é-lhe mostrado primeiro o que vai acontecer: a fase em que a votação está, a fase para onde passa, que datas
se moveram e para onde, e quantos boletins seriam destruídos. As consequências são recalculadas no momento
em que confirma, pelo que uma confirmação deixada à espera enquanto o relógio andou faz o que o estado real
da votação justifica, e não o que a mensagem previa.

Todos os participantes são notificados do que mudou. Os pontos pagos por boletins eliminados são revertidos,
e uma fase recuada fica registada na atividade da votação como qualquer outra alteração.

Um rascunho está isento de tudo isto. Não tem participantes nem boletins, pelo que as suas datas são apenas
datas.

## Quando o relógio atrasa

Suponha que as mudanças automáticas estiveram paradas durante uma hora e que a janela de votação abriu
nessa hora.

A aplicação não espera. **Sempre que uma votação é acedida, a sua fase é reconciliada primeiro**, com
exatamente as mesmas regras que a via automática usa. Assim, a primeira pessoa a abrir essa votação vê-a na fase de
votação, corretamente, e a transição é registada e anunciada nesse momento.

Uma consequência que vale a pena conhecer: se as mudanças automáticas pararem tempo suficiente para que **toda**
a janela de votação decorra, a votação passa diretamente a encerrada sem atravessar a fase de votação. O
registo de auditoria documenta que a votação encerrou; não documenta que começou, e nenhum email de «a
votação está aberta» é enviado.

É intencional. Anunciar que a votação está aberta numa janela que fechou ontem seria mentira, e uma entrada
de auditoria para uma fase em que ninguém pôde agir é pior do que nenhuma entrada.

## Cancelar, arquivar e eliminar

São três coisas diferentes e vale a pena saber qual delas quer.

**Cancelar** termina uma votação às claras. Encerra-a em definitivo, preserva todos os boletins e mantém o
registo legível — o organizador obtém o que queria, a votação terminou, sem destruir provas. Todos os
participantes são avisados.

**Arquivar** guarda uma votação já terminada. Sai de todas as listas, a ligação de participação deixa de
funcionar e nada nela pode ser alterado — mas nada se perde, e o organizador ou um administrador podem
restaurá-la quando quiserem. É a isto que deve recorrer quando um painel está cheio de votações que já
acabaram.

**Eliminar de forma permanente** destrói a votação, todos os boletins nela submetidos e todo o seu
histórico. Só um administrador o pode fazer, só a uma votação já arquivada, e nada o desfaz.

Cancelada é terminal. Uma votação cancelada não pode ser reaberta.

### O arquivo em detalhe

Só pode ser arquivada uma votação que tenha deixado de pedir algo às pessoas: um rascunho, uma votação
encerrada, uma com os resultados publicados ou uma cancelada. Uma votação ainda a recolher opções ou aberta
para votar é recusada — arquivá-la seria retirá-la de debaixo dos pés de quem está a participar, a meio,
sem aviso. Cancele-a primeiro, o que lhes será comunicado, e só depois a arquive.

Enquanto uma votação está arquivada:

- desaparece de todos os painéis, do diretório público e da lista de todas as votações do administrador;
- a ligação de participação devolve «não encontrado», tanto a participantes como a estranhos;
- nada nela pode ser editado, transicionado ou acrescentado — nem pelo organizador, nem por um
  administrador;
- o relógio para. Uma votação arquivada antes de os resultados vencerem não os publica enquanto está fora.

Restaurar devolve-a exatamente como estava, com as opções, os boletins, o histórico e as fixações intactos,
e põe em dia tudo aquilo em que o calendário ficou atrasado entretanto — pelo que uma votação encerrada
configurada para publicar automaticamente publica os resultados ao regressar, e anuncia-os.

As votações arquivadas continuam a contar para os totais da plataforma, para as «votações organizadas» na
classificação e para o que um administrador vê numa conta. Arquivar é uma decisão de uma pessoa sobre o seu
próprio espaço; não é uma afirmação de que a votação nunca aconteceu.

### Eliminar de forma permanente

Um administrador, e só um administrador, pode destruir uma votação arquivada. Não o seu organizador — um
organizador pode guardar a sua votação, mas apagar os boletins que outras pessoas nela submeteram não é uma
decisão que caiba a uma só pessoa.

Remove a votação, as suas opções, os participantes, os convites, todos os boletins e todo o registo de
auditoria, e retira os pontos que a votação atribuiu para que nenhum saldo fique por explicar. O que
sobrevive é uma linha no registo do servidor a documentar que aconteceu, quem o fez e quanto destruiu.

Uma consequência a ter em conta se pretende cancelar uma votação depois de a votação encerrar: uma votação
que publica os resultados **automaticamente** já terá avançado para *resultados publicados* quando for
consultar, e o único movimento disponível a partir daí é voltar a *encerrada*. Retire primeiro os
resultados, depois cancele. Uma votação configurada para publicar manualmente permanece encerrada e pode ser
cancelada diretamente.

Cancelar reverte também os pontos que a votação tenha atribuído — consulte [Pontos](/docs/points).
