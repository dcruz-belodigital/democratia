<?php

declare(strict_types=1);

use App\Support\FormControlAttributes;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

function errorBag(array $errors = []): ViewErrorBag
{
    return (new ViewErrorBag)->put('default', new MessageBag($errors));
}

it('gives a control its name and a matching id', function () {
    $attributes = (new FormControlAttributes)->for('email', null, errorBag());

    expect($attributes)->toBe(['name' => 'email', 'id' => 'email']);
});

it('returns nothing when the control has no owning field', function () {
    $control = new FormControlAttributes;

    expect($control->for(null, 'Some help', errorBag()))->toBe([])
        ->and($control->for('', null, errorBag()))->toBe([]);
});

it('points a control at its help text', function () {
    $attributes = (new FormControlAttributes)->for('title', 'What is being decided?', errorBag());

    expect($attributes['aria-describedby'])->toBe('title-help')
        ->and($attributes)->not->toHaveKey('aria-invalid');
});

it('marks a control invalid and points it at its error', function () {
    $attributes = (new FormControlAttributes)->for('email', null, errorBag([
        'email' => ['The email address field is required.'],
    ]));

    expect($attributes['aria-invalid'])->toBe('true')
        ->and($attributes['aria-describedby'])->toBe('email-error');
});

it('points a control at both its help text and its error', function () {
    $attributes = (new FormControlAttributes)->for('title', 'Help', errorBag([
        'title' => ['Required.'],
    ]));

    expect($attributes['aria-describedby'])->toBe('title-help title-error');
});

it('folds a bracketed name into a usable id and error key', function () {
    $control = new FormControlAttributes;

    expect($control->id('rankings[7]'))->toBe('rankings-7')
        ->and($control->errorKey('rankings[7]'))->toBe('rankings.7')
        ->and($control->id('invitee_ids[]'))->toBe('invitee_ids');
});

it('resolves a bracketed error key against the validator\'s own key', function () {
    $attributes = (new FormControlAttributes)->for('invitee_ids[0]', null, errorBag([
        'invitee_ids.0' => ['The selected invitee is invalid.'],
    ]));

    expect($attributes['aria-invalid'])->toBe('true')
        ->and($attributes['id'])->toBe('invitee_ids-0')
        ->and($attributes['aria-describedby'])->toBe('invitee_ids-0-error');
});

it('never returns a null attribute value', function () {
    foreach ([(new FormControlAttributes)->for('email', null, errorBag()), (new FormControlAttributes)->for('email', 'Help', errorBag(['email' => ['Bad.']]))] as $attributes) {
        foreach ($attributes as $value) {
            expect($value)->toBeString()->not->toBeEmpty();
        }
    }
});
