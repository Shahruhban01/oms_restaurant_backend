<?php
require_once __DIR__ . '/../core/BaseController.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/ActivityLogger.php';

class AuthController extends BaseController {
    private AuthService $service;

    public function __construct() {
        parent::__construct();
        $this->service = new AuthService();
    }

    public function login(array $params = []): void {
        $body = $this->getBody();
        $this->validate($body, [
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);

        $result = $this->service->login($body['email'], $body['password']);
        ActivityLogger::log('login', 'users', $result['user']['id']);
        Response::success($result, 'Login successful');
    }

    public function register(array $params = []): void {
        $body = $this->getBody();
        $this->validate($body, [
            'restaurant_name' => 'required|min:2|max:100',
            'name'            => 'required|min:2|max:100',
            'email'           => 'required|email',
            'password'        => 'required|min:8',
        ]);

        $result = $this->service->registerRestaurant(
            $body['restaurant_name'],
            $body['name'],
            $body['email'],
            $body['password']
        );
        Response::success($result, 'Restaurant registered successfully', 201);
    }

    public function registerSuperAdmin(array $params = []): void {
        $body = $this->getBody();
        $this->validate($body, [
            'name'      => 'required|min:2|max:100',
            'email'     => 'required|email',
            'password'  => 'required|min:8',
            'setup_key' => 'required',
        ]);

        $result = $this->service->registerSuperAdmin(
            $body['name'],
            $body['email'],
            $body['password'],
            $body['setup_key']
        );
        Response::success($result, 'SuperAdmin created successfully', 201);
    }

    public function me(array $params = []): void {
        Response::success($this->authUser);
    }
}
