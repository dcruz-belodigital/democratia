<?php

declare(strict_types=1);

return [

    'title' => 'Opções',
    'heading' => 'Opções',
    'manage_heading' => 'Gerir opções',
    'manage_subheading' => 'As opções passam a ser definitivas assim que a votação começa, porque os boletins de voto se referem a elas.',

    'count' => ':count opção|:count opções',
    'empty' => 'Ainda não foi acrescentada nenhuma opção.',
    'empty_owner' => 'Acrescente pelo menos :count opções para que as pessoas tenham algo em que votar.',
    'empty_participant' => 'Ainda ninguém propôs nada. Seja o primeiro.',

    'fields' => [
        'subject' => 'Opção',
        'subject_help' => 'Um nome curto para o que está a ser proposto.',
        'description' => 'Descrição',
        'description_help' => 'Opcional. Explique a opção para que os participantes possam comparar de forma justa. Apenas texto simples.',
        'attribution_note' => 'Será atribuída a :name, o nome do seu perfil.',
    ],

    'add' => [
        'heading' => 'Acrescentar uma opção',
        'submit' => 'Acrescentar opção',
        'added' => 'Opção acrescentada.',
    ],

    'edit' => [
        'heading' => 'Editar opção',
        'submit' => 'Guardar opção',
        'updated' => 'Opção atualizada.',
    ],

    'remove' => [
        'confirm' => 'Esta opção será removida da votação. Continuar?',
        'removed' => 'Opção removida.',
    ],

    'reorder' => [
        'heading' => 'Ordem de apresentação',
        'help' => 'Esta é a ordem que os participantes veem antes de votar. Não tem efeito na pontuação.',
        'saved' => 'Ordem guardada.',
    ],

    'submitted_by' => 'Proposta por :name',
    'submitted_by_unknown' => 'Autor já não está na plataforma',
    'submitted_by_you' => 'Proposta por você',
    'submitted_anonymously' => 'Autor oculto',
    'your_option' => 'A sua opção',

    'participant' => [
        'closed_notice' => 'A recolha de opções está encerrada nesta votação.',
        'owner_only_notice' => 'Nesta votação, só o responsável acrescenta opções.',
        'opens_at' => 'A recolha de opções abre a :date.',
        'closes_at' => 'A recolha de opções fecha a :date.',
    ],

    /*
     * Rever o que os participantes sugerem. O verbo é «aprovar» e a recusa é «não
     * aceite» em vez de «rejeitada» — o responsável está a decidir entre o que a
     * votação põe à escolha, não a julgar quem fez a sugestão.
     */
    'moderation' => [
        'approve' => 'Aprovar',
        'reject' => 'Não aceitar',
        'approved' => 'Opção aprovada. Passa a fazer parte da votação.',
        'rejected' => 'Opção não aceite. Fica no registo, mas ninguém vai votar nela.',
        'reason' => 'Motivo',
        'reason_placeholder' => 'Porquê? (facultativo)',
        'reason_help' => 'O motivo é facultativo e é mostrado a quem fez a sugestão.',
        'rejected_because' => 'Não aceite: :reason',
        'rejected_note' => 'Esta sugestão não foi aceite, pelo que não consta do boletim.',
        'pending_note' => 'A aguardar aprovação do responsável. Mais ninguém a consegue ver por agora.',
        'awaiting_heading' => 'A aguardar decisão sua',
        'awaiting_note' => 'A votação não pode começar enquanto cada uma destas não for aprovada ou recusada.',
    ],

    'errors' => [
        'not_accepting' => 'Esta votação não está a aceitar opções neste momento.',
        'immutable' => 'As opções já não podem ser alteradas porque a votação começou.',
        'duplicate_subject' => 'Já existe nesta votação uma opção com um nome muito semelhante.',
        'blank_after_trim' => 'Este campo não pode conter apenas espaços ou pontuação.',
        'not_your_option' => 'Só pode alterar uma opção que tenha submetido.',
        'edits_not_allowed' => 'O responsável não permitiu que os participantes alterem as suas opções.',
        'too_many' => 'Esta votação atingiu o máximo de :count opções.',
    ],

];
