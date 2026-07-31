---
title: O ciclo de vida de uma votação
section: Automatização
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
   mesmo momento em que o agendador o faz não consegue produzir dois encerramentos.
6. **Auditada.** Cada transição é registada com quem a fez e em que a votação se tornou.
7. **Anunciada.** A notificação correspondente é enviada depois de a alteração ser confirmada, nunca antes.

## As datas do calendário só se movem para trás

«Começar a votação agora» define a abertura da votação para agora — mas apenas se estivesse no futuro. Uma
data que já passou fica intacta.

Esta única regra é o que torna intercambiáveis os caminhos manual e automático. Aplicar uma transição que
estava prevista para ontem não reescreve a data de ontem para agora, pelo que o registo permanece verdadeiro.

## Quando o relógio atrasa

Suponha que o agendador esteve em baixo durante uma hora e que a janela de votação de uma votação abriu
nessa hora.

A aplicação não espera. **Sempre que uma votação é acedida, a sua fase é reconciliada primeiro**, com
exatamente a mesma lógica que o agendador usa. Assim, a primeira pessoa a abrir essa votação vê-a na fase de
votação, corretamente, e a transição é registada e anunciada nesse momento.

Uma consequência que vale a pena conhecer: se o agendador estiver em baixo tempo suficiente para que **toda**
a janela de votação decorra, a votação passa diretamente a encerrada sem atravessar a fase de votação. O
registo de auditoria documenta que a votação encerrou; não documenta que começou, e nenhum email de «a
votação está aberta» é enviado.

É intencional. Anunciar que a votação está aberta numa janela que fechou ontem seria mentira, e uma entrada
de auditoria para uma fase em que ninguém pôde agir é pior do que nenhuma entrada.

## Cancelar em vez de eliminar

**Só um rascunho pode ser eliminado.** Um rascunho nunca esteve visível para ninguém, pelo que não pode ter
boletins, e eliminá-lo é seguro.

**Todo o resto é cancelado.** Cancelar encerra a votação em definitivo, preserva todos os boletins e mantém o
registo legível. O organizador obtém o que queria — a votação terminou — sem destruir provas.

Cancelada é terminal. Uma votação cancelada não pode ser reaberta.

Uma consequência a ter em conta se pretende cancelar uma votação depois de a votação encerrar: uma votação
que publica os resultados **automaticamente** já terá avançado para *resultados publicados* quando for
consultar, e o único movimento disponível a partir daí é voltar a *encerrada*. Retire primeiro os
resultados, depois cancele. Uma votação configurada para publicar manualmente permanece encerrada e pode ser
cancelada diretamente.

Cancelar reverte também os pontos que a votação tenha atribuído — consulte [Pontos](/docs/points).
