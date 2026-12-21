<?php

namespace App\Domain;

enum ViewableTable: string
{
    case Cities = 'cities';
    case Countries = 'countries';
    case Emails = 'emails';
    case Gigs = 'gigs';
    case Magnets = 'magnets';
    case News = 'news';
    case Photos = 'photos';
    case Tags = 'tags';
    case Trips = 'trips';
}
