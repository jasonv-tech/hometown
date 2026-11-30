# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
"""Price home-service jobs from text, photos or a conversation with the Hometown Estimate API."""

from hometown_estimator._client import Hometown
from hometown_estimator._generated.errors import *  # noqa: F403 -- one class per catalog code, listed in its __all__
from hometown_estimator._generated.errors import __all__ as _errors
from hometown_estimator._generated.version import API_VERSION
from hometown_estimator._version import SDK_VERSION
from hometown_estimator.errors import APIConnectionError, HometownError, WebhookSignatureError
from hometown_estimator.webhooks import verify_webhook

__all__ = [  # noqa: PLE0604 -- extended with the generated error classes
    "API_VERSION",
    "SDK_VERSION",
    "APIConnectionError",
    "Hometown",
    "HometownError",
    "WebhookSignatureError",
    "verify_webhook",
    *_errors,
]
