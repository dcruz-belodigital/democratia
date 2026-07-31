---
title: Idioma e aspeto
section: Preferências
summary: Mudar de idioma e de aspeto, como cada escolha é guardada, e como acrescentar outro idioma.
---

A Democratia está disponível em inglês e em português europeu, com temas claro, escuro e do sistema. São
independentes: mudar um nunca muda o outro.

## Mudar

Ambos estão no **menu da conta**, no canto superior direito — os mesmos dois controlos, com ou sem sessão
iniciada. O aspeto é um controlo segmentado claro / escuro / sistema; o idioma é uma lista com a escolha
atual assinalada.

São submissões de formulário normais, pelo que cada um funciona com o JavaScript desativado. O painel do menu
precisa de Alpine para abrir, e por isso os mesmos dois controlos estão também na página da sua conta, que é
o caminho para eles sem JavaScript.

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

Duas coisas permanecem em inglês por opção: os valores guardados na base de dados e tudo o que um
programador lê (nomes de classes, nomes de rotas, mensagens de registo).

**Estas páginas de documentação são traduzidas página a página.** As páginas destinadas a quem usa a
plataforma estão disponíveis nos dois idiomas; as de instalação, configuração e desenvolvimento estão apenas
em inglês. Uma página sem tradução é apresentada em inglês com um aviso a dizê-lo, e a coleção nunca encurta —
todas as páginas continuam acessíveis em todos os idiomas, o que é o que permite traduzi-las uma a uma. O
registo de alterações está totalmente traduzido.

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

Vale a pena explicar porque a maioria dos sítios faz de outra forma. A abordagem habitual é um pequeno script
que lê o armazenamento local antes de a página ser desenhada, o que funciona mas obriga a permitir scripts
embutidos na Content Security Policy. A Democratia não tem esse script: nos modos claro e escuro o servidor
declara a escolha, e no modo sistema não declara nada e deixa uma consulta de media CSS decidir.

A consequência prática: **o tema não precisa de exceção `script-src`, nem de nonce, nem de hash.**

## Cor e contraste

Todas as cores vêm de um token com nome — superfície, texto, texto atenuado, contorno, destaque, sucesso,
aviso, perigo, anel de foco — definido uma vez para claro e uma vez para escuro. Um ecrã é escrito uma vez e
funciona nos dois temas; não existe uma segunda cópia de nenhuma página.

Os anéis de foco têm o mesmo tratamento em todo o lado e estão sempre visíveis, nos dois temas. O contraste
foi escolhido tendo como referência o WCAG AA para texto corrido.

## Acrescentar outro idioma

1. Copie `lang/en` para `lang/<código>` e traduza os valores. Não toque nas chaves.
2. Acrescente o idioma a `config/democratia.php`, com as variantes do Carbon e do Intl — essas usam
   sublinhados, como `fr_FR`:

   ```php
   'fr' => ['label' => 'Français', 'carbon' => 'fr', 'intl' => 'fr_FR'],
   ```

3. Opcionalmente, acrescente `resources/markdown/documentation/<código>` para a documentação traduzida.
   Qualquer página que não traduza recorre ao inglês.
4. Corra os testes de tradução:

   ```bash
   php artisan test --filter=Translation
   ```

   Indicam todas as chaves que faltaram e todos os valores ainda em inglês.

Não é preciso alterar mais nada. O selecionador, a preferência da conta e o middleware de idioma leem todos
essa entrada de configuração.

> **Uma armadilha que vale a pena conhecer.** As regras de plural do Laravel são indexadas por códigos de
> idioma com sublinhado, como `pt_PT`, enquanto a Democratia usa a forma com hífen `pt-PT` para o idioma e
> para o diretório. Um pequeno adaptador liga os dois. Sem ele, todos os plurais em português recorreriam
> silenciosamente ao singular — o tipo de erro que passa por gralha durante meses.
