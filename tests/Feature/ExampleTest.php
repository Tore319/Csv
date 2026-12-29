<?php

it('opens Angular from the home and portfolio entry points', function () {
    $this->get('/')->assertRedirect('/app');
    $this->get('/app')->assertRedirect('/csv-app/');
});
