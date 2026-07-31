---
title: Métodos de votação
section: Conduzir uma votação
summary: Como funcionam a ordenação por preferência e a votação por aprovação, como cada uma é pontuada e como são tratados os empates.
---

A Democratia suporta dois métodos. Ambos são contados sempre da mesma forma e podem ser recalculados a
partir dos boletins guardados em qualquer momento.

## Ordenação por preferência

Cada opção recebe uma posição, exatamente uma vez. A posição 1 é a sua preferida.

O ecrã de votação dá-lhe três formas de o fazer, todas escrevendo no mesmo campo:

- **Arrastar** uma opção para uma nova posição.
- **Botões para cima e para baixo** em cada linha, acessíveis por teclado, com o foco a acompanhar a
  linha movida.
- **Uma lista de posições** em cada linha, que é o verdadeiro campo do formulário.

Como a lista é o campo real, o boletim é submetido corretamente com o JavaScript desativado — bastaria
definir as posições à mão em vez de arrastar.

### Contagem de Borda

Com `n` opções, o primeiro lugar vale `n − 1` pontos, o segundo `n − 2`, e o último nenhum.

Com quatro opções:

| Posição | Pontos |
| --- | --- |
| 1.ª | 3 |
| 2.ª | 2 |
| 3.ª | 1 |
| 4.ª | 0 |

Uma opção que todos colocam em segundo pode vencer uma opção que metade dos votantes coloca em primeiro
e a outra metade em último. É o método a funcionar como pretendido: premeia a aceitabilidade ampla em vez
da polarização. Se quer que vença a opção com mais primeiros lugares, a ordenação por preferência é o
método errado.

### O que o servidor verifica

Nada no boletim submetido é dado como certo. Antes de escrever uma única linha, o servidor exige que:

- todas as opções da votação apareçam **exatamente uma vez**,
- nenhuma opção apareça duas vezes,
- nenhuma opção pertença a outra votação,
- nenhuma posição esteja duplicada, e
- as posições formem uma sequência completa de 1 a `n`.

A base de dados garante as duas últimas de forma independente: uma preferência por opção em cada boletim,
e uma opção por posição em cada boletim.

## Aprovação

Seleciona as opções que aprova. Cada seleção vale um ponto. A página de resultados mostra também a
proporção de boletins que aprovou cada opção.

- É obrigatória pelo menos uma seleção. Um boletim de aprovação vazio seria indistinguível de não votar.
- Nunca mais do que o limite da votação. A interface desativa as restantes caixas quando o limite é
  atingido, mas isso é apenas uma cortesia — **o servidor verifica o limite outra vez**, porque uma caixa
  desativada não protege nada.
- Opções duplicadas ou de outra votação são rejeitadas, como nos boletins ordenados.

## Como são resolvidos os empates

Duas opções podem estar genuinamente empatadas, e a Democratia di-lo em vez de inventar um vencedor.

**Nas votações ordenadas**, por ordem:

1. **Pontuação total mais alta.**
2. **Mais primeiros lugares.** Continua igual? Mais segundos lugares. Continua igual? Terceiros, e assim
   por diante em todas as posições.
3. **Um empate.** As opções que não se conseguem separar partilham a posição e são assinaladas como
   empatadas.

**Nas votações por aprovação** não existe segundo passo. Aprovações iguais são um empate, porque nada num
boletim de aprovação distingue duas opções aprovadas pelo mesmo número de pessoas.

Duas coisas nunca são usadas como critério de desempate:

- **A hora de submissão.** Quem votasse primeiro venceria em silêncio. Isso não é um resultado
  democrático, é um acidente de calendário.
- **O acaso.** Um resultado tem de ser reproduzível a partir dos boletins guardados. Se se lançar um
  dado, não é.

A página de resultados do organizador mostra o detalhe do desempate: para cada par de opções de outro
modo iguais, qual a posição que as separou, ou que nada as conseguiu separar.

## Um exemplo resolvido

Três opções, cinco boletins, ordenação por preferência:

| Boletim | 1.º | 2.º | 3.º |
| --- | --- | --- | --- |
| 1 | Alpha | Beta | Gamma |
| 2 | Alpha | Gamma | Beta |
| 3 | Alpha | Beta | Gamma |
| 4 | Beta | Gamma | Alpha |
| 5 | Beta | Gamma | Alpha |

Com três opções, o primeiro lugar vale 2 e o segundo 1.

- **Alpha** — três primeiros, dois terceiros: `3 × 2 = 6`
- **Beta** — dois primeiros, dois segundos: `(2 × 2) + (2 × 1) = 6`
- **Gamma** — três segundos: `3 × 1 = 3`

Alpha e Beta estão iguais com 6. Alpha teve três primeiros lugares contra dois de Beta, pelo que
**Alpha vence no primeiro critério de desempate.** A página de resultados indica exatamente isso, nomeando
a posição 1 como aquilo que as separou.

## Acrescentar outro método

Os dois algoritmos de pontuação assentam num contrato pequeno, e nenhum controlador ou vista sabe qual
está em uso. Acrescentar Condorcet, voto alternativo ou pontuação directa significa escrever uma classe.
Consulte [Para quem desenvolve](/docs/for-developers).
