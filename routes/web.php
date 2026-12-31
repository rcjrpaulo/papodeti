<?php

declare(strict_types=1);

use App\Http\Controllers\ArticleCategoryController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CategoryArticleController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Auth::routes();

Route::group(['middleware' => 'auth'], function () {
    Route::view('/home', 'home')->name('home');

    Route::resource('articles', ArticleController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('comments', CommentController::class);
    Route::resource('users', UserController::class);

    Route::get('article_categories/{article}/edit', [ArticleCategoryController::class, 'edit'])->name('article_categories.edit');
    Route::put('article_categories/{article}', [ArticleCategoryController::class, 'update'])->name('article_categories.update');
    Route::get('category_articles/{category}/edit', [CategoryArticleController::class, 'edit'])->name('category_articles.edit');
    Route::put('category_articles/{category}', [CategoryArticleController::class, 'update'])->name('category_articles.update');
});
