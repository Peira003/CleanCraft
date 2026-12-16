<?php

namespace App\Controllers;

class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('home', [], ['title' => 'CleanCraft', 'styles' => ['home'], 'scripts' => ['home']]);
    }
}
