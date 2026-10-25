<?php

namespace App\Couriers\Pathao;

use App\Couriers\CourierException;

/**
 * Pathao's own refusals and faults. The behaviour is the courier's shared one: the console
 * tells "it said no" from "it never answered" the same way whoever it was talking to.
 */
class PathaoException extends CourierException {}
