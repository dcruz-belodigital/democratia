---
title: Idioma e aspeto
section: Preferências
summary: Mudar de idioma e de aspeto, como cada escolha é guardada, e o que está traduzido.
---

A Democratia está disponível em inglês e em português europeu, com temas claro, escuro e do sistema. São
independentes: mudar um nunca muda o outro.

## Mudar

Ambos estão no **menu da conta**, no canto superior direito — os mesmos dois controlos, com ou sem sessão
iniciada. O aspeto é um controlo segmentado claro / escuro / sistema; o idioma é uma lista com a escolha
atual assinalada.

São submissões de formulário normais, pelo que cada um funciona com o JavaScript desativado. O painel do menu
precisa de JavaScript para abrir, e por isso os mesmos dois controlos estão também na página da sua conta, que
é o caminho para eles sem ele.

Mudar qualquer das preferências devolve-o à página onde estava.

## Como o idioma é guardado

O idioma ativo é resolvido nesta ordem, ganhando a primeira correspondência:

1. **A preferência da sua conta**, se tiver sessão iniciada.
2. **Uma escolha explícita nesta sessão**, para quem não tem conta.
3. **Um cookie de longa duração**, para que essa escolha sobreviva a uma visita futura.
4. **A predefinição da aplicação**, inglês.

Como uma escolha com sessão iniciada fica na conta, acompanha-o em todos os dispositivos onde inicie sessão.

Os endereços não são localizados. `/polls/abc123` é o mesmo endereço nos dois idiomas, pelo que uma ligação
funciona para quem a receber e cada pessoa vê-a no seu idioma.

## O que está traduzido

Tudo o que uma pessoa lê: navegação, botões, títulos, estados vazios, mensagens de validação, mensagens de
autenticação, emails, notificações, nomes das fases, nomes dos métodos de votação, descrições de datas,
etiquetas das contagens decrescentes, texto de acessibilidade e páginas de erro.

As datas e os números seguem também o idioma. E os plurais — «1 opção» e «4 opções» estão ambos corretos, o
que exige mais do que acrescentar um «s».

Duas coisas permanecem em inglês por opção: aquilo que alguém escreveu numa votação e a documentação
técnica guardada no repositório para quem administra a instalação.

**Estas páginas são traduzidas uma a uma.** Quase todas estão disponíveis nos dois idiomas. Uma página sem
tradução é apresentada em inglês com um aviso a dizê-lo, e a lista nunca encurta — todas as páginas
continuam acessíveis em todos os idiomas, o que é o que permite traduzi-las uma a uma. O registo de
alterações está totalmente traduzido.

## Como o aspeto é guardado

Da mesma forma: a preferência da sua conta se tiver sessão iniciada, caso contrário um cookie de longa
duração.

Três modos:

- **Claro** — sempre claro.
- **Escuro** — sempre escuro.
- **Acompanhar o sistema** — segue a definição do sistema operativo e muda com ela. É a predefinição.

## Sem piscar de tema errado

O tema é decidido pelo servidor e escrito na etiqueta de abertura da página, pelo que a paleta correta está no
primeiro byte de HTML. Não existe momento em que as cores erradas possam ser pintadas.

A maioria dos sítios resolve isto com um pequeno script que corre antes de a página ser desenhada. A
Democratia não tem esse script: nos modos claro e escuro o servidor declara a escolha, e no modo sistema não
declara nada e deixa a definição do seu sistema operativo decidir.

## Cor e contraste

Os dois temas são construídos a partir de um único conjunto de cores com nome, pelo que cada ecrã existe uma
só vez e está correto em ambos — não há uma segunda cópia, mais escura, de nenhuma página à espera de se
desencontrar da primeira.

Os anéis de foco têm o mesmo tratamento em todo o lado e estão sempre visíveis, nos dois temas. O contraste
foi escolhido tendo como referência o WCAG AA para texto corrido.
