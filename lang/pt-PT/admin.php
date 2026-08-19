<?php

declare(strict_types=1);

return [

    'title' => 'Administração',
    'heading' => 'Administração',
    'subheading' => 'Contas e votações em toda a plataforma.',

    'overview' => [
        'users_title' => 'Contas',
        'polls_title' => 'Votações por fase',
        'polls_archived' => '(:count arquivadas)',
        'participation_title' => 'Participação',
        'secrecy_note' => 'Estes números são apenas contagens. Os totais por opção permanecem inacessíveis até uma votação publicar os resultados — essa regra aplica-se aos administradores exatamente como se aplica ao responsável de uma votação.',
    ],

    'stats' => [
        'users' => 'Contas',
        'admins' => 'Administradores',
        'unverified' => 'Endereços não confirmados',
        'polls' => 'Votações',
        'participants' => 'Participantes',
        'legacy_guests' => 'dos quais anteriores às contas',
        'ballots' => 'Boletins submetidos',
    ],

    'users' => [
        'title' => 'Contas',
        'heading' => 'Contas',
        'subheading' => 'Todas as contas registadas, o que criaram e onde participam.',
        'empty' => 'Nenhuma conta corresponde a estes filtros.',
        'detail_heading' => 'Conta',
        'joined' => 'Registou-se a :date',
        'never_verified' => 'Endereço não confirmado',
        'verified_at' => 'Endereço confirmado a :date',
        'owned_polls' => 'Votações criadas',
        'participations' => 'Votações em que participou',
        'invitations' => 'Convites recebidos',
        'recent_polls' => 'Votações atualizadas mais recentemente',
        'no_polls' => 'Esta conta não criou nenhuma votação.',
        'you' => 'Esta conta é a sua',

        'filters' => [
            'heading' => 'Filtrar contas',
            'role' => 'Perfil',
            'role_any' => 'Qualquer perfil',
            'verified' => 'Endereço',
            'verified_any' => 'Confirmado ou não',
            'verified_yes' => 'Confirmado',
            'verified_no' => 'Não confirmado',
            'search' => 'Pesquisar por nome ou email',
            'results_count' => ':count conta encontrada|:count contas encontradas',
        ],

        'role_section' => 'Perfil',
        'role_help' => 'Um administrador gere todas as contas e acede a todas as votações. Promova com parcimónia.',
        'role_submit' => 'Alterar perfil',
        'role_updated' => 'O perfil de :name foi alterado.',

        'verify_section' => 'Confirmar endereço',
        'verify_help' => 'Confirme este endereço em nome do titular da conta, para quando não consegue receber o email. A ação é registada no log da aplicação.',
        'verify_submit' => 'Marcar como confirmado',
        'email_verified' => 'O endereço de :name está agora confirmado.',

        'danger_section' => 'Eliminar conta',
        'delete_help' => 'Só pode ser eliminada uma conta que não tenha criado votações nem participado em nenhuma. Qualquer outra deixaria uma votação órfã ou destruiria um boletim de voto, e a base de dados recusa.',
        'delete_submit' => 'Eliminar conta',
        'delete_confirm' => 'Esta conta será eliminada definitivamente. Continuar?',
        'deleted' => 'A conta de :name foi eliminada.',
    ],

    'polls' => [
        'title' => 'Todas as votações',
        'heading' => 'Todas as votações',
        'subheading' => 'Todas as votações desta plataforma, seja quem for o organizador.',
        'search_placeholder' => 'Pesquisar por título',
        'empty' => 'Ainda não existem votações nesta plataforma.',
        'empty_archived' => 'Nenhuma votação desta plataforma está arquivada.',
        'all_scope' => 'Tudo nesta plataforma',
        'admin_notice' => 'Está a ver esta votação como administrador e não como responsável.',
    ],

    'nav' => [
        'overview' => 'Resumo',
        'users' => 'Contas',
        'all_polls' => 'Todas as votações',
    ],

    'errors' => [
        'admin_only' => 'Esta área está limitada a administradores.',
        'cannot_change_own_role' => 'Não pode alterar o seu próprio perfil. Peça a outro administrador.',
        'cannot_delete_self' => 'Não pode eliminar a sua própria conta.',
        'user_has_records' => 'Esta conta criou votações ou participou em alguma, pelo que não pode ser eliminada.',
        'already_verified' => 'Este endereço já está confirmado.',
    ],

];
