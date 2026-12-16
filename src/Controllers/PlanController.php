<?php

namespace App\Controllers;

use App\ErrorPage;
use App\Models\LoginAttempt;
use App\Models\Plan;
use App\Models\Schedule;

class PlanController extends Controller
{
    public function chooser(): void
    {
        $userId = $this->requireLogin();
        $this->render('plans/chooser', ['plany' => Plan::forUser($userId)], ['title' => 'Twoje plany', 'styles' => ['forms']]);
    }

    public function showCreate(): void
    {
        $this->requireLogin();
        $this->render('plans/create', [], ['title' => 'Utwórz plan', 'styles' => ['forms']]);
    }

    public function create(): void
    {
        $userId = $this->requireLogin();
        $name = trim($_POST['name'] ?? '');

        if ($name === '' || mb_strlen($name) > 120) {
            $this->redirectWithError('/plans/create', 'Podaj nazwę planu (maks. 120 znaków).');
        }

        $planId = Plan::create($name, $userId);
        $this->redirect('/plan/' . $planId);
    }

    public function showJoin(): void
    {
        $this->requireLogin();
        $this->render('plans/join', [], ['title' => 'Dołącz do planu', 'styles' => ['forms']]);
    }

    public function join(): void
    {
        $userId = $this->requireLogin();
        $this->joinWithCode($userId, $_POST['code'] ?? '');
    }

    public function joinByLink(string $code): void
    {
        if (empty($_SESSION['userId'])) {
            $_SESSION['pending_join_code'] = $code;
            $this->redirect('/login');
        }

        $plan = Plan::findByCode($code);
        if (!$plan) {
            ErrorPage::show(404, 'Nieprawidłowy link', 'Ten kod zaproszenia nie istnieje albo został unieważniony.');
        }

        if (Plan::isMember((int) $plan['id'], (int) $_SESSION['userId'])) {
            $this->redirect('/plan/' . $plan['id']);
        }

        $this->render('plans/confirm_join', [
            'plan' => $plan,
            'inviteCode' => strtoupper(trim($code)),
        ],
        ['title' => 'Dołącz do planu', 'styles' => ['forms']]
        );
    }

    public function confirmJoin(string $code): void
    {
        $userId = $this->requireLogin();
        $this->joinWithCode($userId, $code);
    }

    private function joinWithCode(int $userId, string $code): never
    {
        $ip = $this->clientIp();

        if (LoginAttempt::isBlocked('join', $ip)) {
            $this->redirectWithError('/plans/join', 'Zbyt wiele błędnych kodów. Spróbuj ponownie za 15 minut.');
        }

        $plan = Plan::findByCode($code);

        if (!$plan) {
            LoginAttempt::record('join', $ip);
            $this->redirectWithError('/plans/join', 'Nie znaleziono planu o takim kodzie.');
        }

        Plan::addMember((int) $plan['id'], $userId);
        $this->redirect('/plan/' . $plan['id']);
    }

    public function regenerateCode(string $id): void
    {
        $userId = $this->requireLogin();
        $planId = (int) $id;

        if (!Plan::isOwner($planId, $userId)) {
            ErrorPage::show(403, 'Brak uprawnień', 'Tylko właściciel może zmienić kod zaproszenia.');
        }

        Plan::regenerateCode($planId);
        $this->redirect('/plan/' . $planId);
    }

    public function show(string $id): void
    {
        $userId = $this->requireLogin();
        $planId = (int) $id;

        $plan = Plan::findById($planId);
        $members = Plan::members($planId);

        if(!$plan || !in_array($userId, array_column($members, 'id'), true)) {
            ErrorPage::show(404, 'Nie znaleziono planu','Ten plan nie istnieje albo nie masz do niego dostępu.');
        }

        $this->render('dashboard', [
            'plan' => $plan,
            'users' => $members,
            'isOwner' => Plan::isOwner($planId, $userId),
            'schedule' => Schedule::forPlan($planId),
        ],
        ['title' => $plan['name'],
        'styles' => ['dashboard'],
        'scripts' => ['modal', 'kalendarz']]
        );
    }

    public function removeMember(string $id, string $memberId): void
    {
        $userId = $this->requireLogin();
        $planId = (int) $id;
        $targetId = (int) $memberId;

        if (!Plan::isOwner($planId, $userId) || $targetId === $userId) {
            ErrorPage::show(403, 'Brak uprawnień', 'Nie posiadasz uprawnień do tej akcji.');
        }

        Plan::removeMember($planId, $targetId);
        $this->redirect('/plan/' . $planId);
    }

    public function leavePlan(string $id): void
    {
        $userId = $this->requireLogin();
        Plan::removeMember((int) $id, $userId);
        $this->redirect('/plans');
    }

    public function setWeek(string $id): void
    {
        $userId = $this->requireLogin();
        $planId = (int) $id;

        if (!Plan::isOwner($planId, $userId)) {
            $this->json(['ok' => false], 403);
        }

        $week = $_POST['week'] ?? '';
        $target = (int) ($_POST['user_id'] ?? 0);

        $date = \DateTime::createFromFormat('Y-m-d', $week);
        if (!$date || $date->format('Y-m-d') !== $week || $date->format('N') !== '1') {
            $this->json(['ok' => false], 422);
        }

        if ($target === 0) {
            Schedule::clear($planId,$week);
        } else {
            $memberIds = array_map('intval', array_column(Plan::members($planId), 'id'));
            if (!in_array($target, $memberIds, true)) {
                $this->json(['ok' => false], 422);
            }
            Schedule::set($planId, $week, $target);
        }

        $this->json(['ok' => true]);
    }

}