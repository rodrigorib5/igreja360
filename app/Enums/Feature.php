<?php

namespace App\Enums;

enum Feature: string
{
    case OnlineGiving = 'online_giving';
    case EventManagement = 'event_management';
    case MemberDirectory = 'member_directory';
    case SmallGroups = 'small_groups';
    case WorshipPlanning = 'worship_planning';
    case ChildCheckin = 'child_checkin';

    public function label(): string
    {
        return match ($this) {
            self::OnlineGiving => 'Online Giving',
            self::EventManagement => 'Event Management',
            self::MemberDirectory => 'Member Directory',
            self::SmallGroups => 'Small Groups',
            self::WorshipPlanning => 'Worship Planning',
            self::ChildCheckin => 'Child Check-in',
        };
    }
}
