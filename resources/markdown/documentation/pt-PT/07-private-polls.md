---
title: Votações privadas e convites
section: Acesso e participantes
summary: Convidar pessoas, revogar acessos, e o que acontece a um boletim depois disso.
---

Uma votação privada é visível apenas para as pessoas que o organizador convida. A todas as outras é dito
que a votação não existe.

## Convidar pessoas

Na página de convites da votação, procure alguém por nome ou endereço de email e selecione-o. Os convites
referem-se a **contas existentes** — não há convite por endereço de email, pelo que só pode convidar
pessoas que já se registaram.

Todos os convidados recebem uma notificação na aplicação e um email em fila, no seu próprio idioma, com uma
ligação direta para a votação. A votação passa também a aparecer no painel de cada um.

Convidar é idempotente. Guardar a mesma lista duas vezes não envia um segundo email, e a base de dados tem
uma restrição de unicidade sobre o par votação/pessoa como salvaguarda.

## Os erros de acesso são deliberadamente vagos

Quem não foi convidado não recebe «não tem permissão para ver esta votação». Recebe **não encontrado**,
exatamente como se a ligação estivesse errada.

É intencional. «Proibido» confirmaria que existe uma votação naquele endereço, o que é em si informação —
que está a ser tomada uma decisão, e mais ou menos quando. A página de erro é genérica e não menciona
nenhuma votação.

O mesmo se aplica a um rascunho: até ser publicado, todos menos o organizador recebem «não encontrado».

## Revogar acessos

Revogar bloqueia imediatamente toda a participação futura. A pessoa deixa de ver a votação, não pode votar
e não pode alterar nada do que tenha submetido.

**Um boletim que já tenha registado é preservado e continua a contar.**

Esta é uma decisão deliberada que vale a pena tornar explícita. A alternativa — apagar o boletim —
permitiria a um organizador alterar um resultado publicado ou pendente retirando votantes depois do facto.
É precisamente aquilo que uma ferramenta de votação não pode permitir. Por isso o boletim sobrevive, o
registo de atividade documenta que foi preservado, e a contagem mantém-se honesta.

Voltar a convidar alguém cujo acesso foi revogado restaura-o e envia um novo convite.

## Quem pode fazer o quê

| | Organizador | Convidado | Com sessão, não convidado | Sem sessão |
| --- | --- | --- | --- | --- |
| Ver a votação | sim | sim | não encontrado | não encontrado |
| Acrescentar opções | sim | se a votação o permitir | não | não |
| Votar | sim | sim | não | não |
| Ver resultados publicados | sim | sim | não encontrado | não encontrado |
| Gerir a votação | sim | não | não | não |
| Exportar resultados | sim | não | não | não |

Cada linha é uma verificação de política no servidor, testada contra toda a matriz. Nenhuma linha depende
de um botão escondido.

## As votações públicas não usam convites

A gestão de convites não está disponível numa votação pública e os pontos de acesso recusam-na — a ligação
*é* a autorização. Se precisa de controlar quem participa, torne a votação privada.

## Regenerar a ligação

Os convidados continuam a chegar a uma votação privada pela sua ligação não adivinhável, pelo que, se essa
ligação escapar, o organizador pode regenerá-la. O endereço antigo deixa de funcionar imediatamente, para
todos. Os convites não são afetados; muda apenas o endereço.

## Quando preferir uma votação privada

Use uma sempre que fosse problemático alguém votar duas vezes.

Ambos os tipos de votação exigem agora conta para participar, e em ambos a base de dados permite exatamente
um boletim por conta. A diferença é **quem tem direito a um**: uma votação pública admite qualquer pessoa
que se registe, pelo que alguém determinado pode confirmar um segundo endereço e votar de novo. Uma votação
privada admite exatamente as contas da sua lista de convites, o que torna um segundo boletim impossível e
não apenas inconveniente.
