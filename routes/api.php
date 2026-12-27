<?php

Route::group(['prefix' => 'v1', 'as' => 'api.', 'namespace' => 'Api\V1\Admin', 'middleware' => ['auth:sanctum']], function () {
});

Route::group(['prefix' => 'v1', 'as' => 'api.', 'namespace' => 'Api\V1'], function () {
    Route::get('whatsapp/queries', 'WhatsappApiController@getQueries');
    Route::get('whatsapp/answer', 'WhatsappApiController@getAnswer');
    Route::get('whatsapp/answer-by-text', 'WhatsappApiController@getAnswerByText');
});

// Public gateway for connected subscribers to send messages/OTP from their own
// number, using their own per-subscriber API key (not the internal engine key).
Route::group(['prefix' => 'v1', 'as' => 'api.', 'namespace' => 'Api\V1', 'middleware' => ['subscriber.api_key', 'throttle:60,1']], function () {
    Route::post('messages/send', 'MessageApiController@send');
});
