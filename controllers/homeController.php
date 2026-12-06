<?php

class homeController{

    public function index()
    {
        $view = "views/home/home.php";
        include_once 'views/main.php';
    }
}