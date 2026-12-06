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
        };
    }
}
