<?php

declare(strict_types=1);

namespace Store\Controllers;

use Store\Helpers\HttpError;
use Store\Helpers\Input;
use Store\Helpers\Response;
use Store\Helpers\Session;
use Store\Models\Reviews;

final class ReviewController
{
    public function __construct(private readonly Reviews $reviews)
    {
    }

    public function create(int $user, int $product, string $slug): never
    {
        $this->submit($user, $product);
        Session::flash('Đã đăng đánh giá của bạn.');
        Response::redirect('product', ['id'=>$slug]);
    }

    public function createFromOrder(int $user, int $product, string $orderNumber): never
    {
        $this->submit($user, $product);
        Session::flash('Đã gửi đánh giá cho sản phẩm.');
        Response::redirect('order', ['number'=>$orderNumber]);
    }

    private function submit(int $user, int $product): void
    {
        Session::verifyCsrf();
        $rating = Input::integer($_POST, 'rating');
        $title = Input::field($_POST, 'title', 140);
        $body = trim(Input::raw($_POST, 'body'));
        if ($rating < 1 || $rating > 5 || strlen($body) > 8000 ||
            !preg_match('/\A[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]{1,2000}\z/u', $body) ||
            (trim(Input::raw($_POST, 'title')) !== '' && $title === '')) {
            throw new HttpError(422, 'Chọn số sao từ 1 đến 5 và nhập nhận xét tối đa 2.000 ký tự.');
        }
        $this->reviews->create($user, $product, $rating, $title, $body);
    }
}
