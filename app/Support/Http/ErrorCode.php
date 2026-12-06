<?php

namespace App\Support\Http;

/** Stable machine-readable API error codes (BUILD-SPEC §22). */
enum ErrorCode: string
{
    case ValidationFailed = 'VALIDATION_FAILED';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Forbidden = 'FORBIDDEN';
    case NotFound = 'NOT_FOUND';
    case PlanLimit = 'PLAN_LIMIT';
    case SlotTaken = 'SLOT_TAKEN';
    case AlreadyBooked = 'ALREADY_BOOKED';
    case SessionFull = 'SESSION_FULL';
    case BookingClosed = 'BOOKING_CLOSED';
    case NotEditable = 'NOT_EDITABLE';
    case IncompletePrescription = 'INCOMPLETE_PRESCRIPTION';
    case DuplicateReference = 'DUPLICATE_REFERENCE';
    case PaymentAwaitingReview = 'PAYMENT_AWAITING_REVIEW';
    case MethodUnavailable = 'METHOD_UNAVAILABLE';
    case GatewayUnavailable = 'GATEWAY_UNAVAILABLE';
    case NotPending = 'NOT_PENDING';
    case ServerError = 'SERVER_ERROR';
    case RateLimited = 'RATE_LIMITED';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case SessionExpired = 'SESSION_EXPIRED';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';
    case HttpError = 'HTTP_ERROR';

    /** The code for an HTTP status raised via abort() or a framework HttpException. */
    public static function forStatus(int $status): self
    {
        return match (true) {
            $status === 401 => self::Unauthenticated,
            $status === 402 => self::PlanLimit,
            $status === 403 => self::Forbidden,
            $status === 404 => self::NotFound,
            $status === 405 => self::MethodNotAllowed,
            $status === 419 => self::SessionExpired,
            $status === 422 => self::ValidationFailed,
            $status === 429 => self::RateLimited,
            $status === 503 => self::ServiceUnavailable,
            $status >= 500 => self::ServerError,
            default => self::HttpError,
        };
    }

    public function defaultMessage(): string
    {
        return match ($this) {
            self::ValidationFailed => __('The given data was invalid.'),
            self::Unauthenticated => __('Unauthenticated.'),
            self::Forbidden => __('Forbidden.'),
            self::NotFound => __('Not found.'),
            self::PlanLimit => __('Your plan limit has been reached.'),
            self::SlotTaken => __('That slot is already taken.'),
            self::AlreadyBooked => __('Already booked.'),
            self::SessionFull => __('This session is full.'),
            self::BookingClosed => __('Booking is closed.'),
            self::NotEditable => __('This record can no longer be edited.'),
            self::IncompletePrescription => __('The prescription is incomplete.'),
            self::DuplicateReference => __('That reference has already been used.'),
            self::PaymentAwaitingReview => __('The payment is awaiting review.'),
            self::MethodUnavailable => __('That method is unavailable.'),
            self::GatewayUnavailable => __('The payment gateway is unavailable.'),
            self::NotPending => __('This record is not pending.'),
            self::ServerError => __('Server error.'),
            self::RateLimited => __('Too many requests.'),
            self::MethodNotAllowed => __('Method not allowed.'),
            self::SessionExpired => __('Session expired.'),
            self::ServiceUnavailable => __('Service unavailable.'),
            self::HttpError => __('Request failed.'),
        };
    }
}
