# SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
# SPDX-License-Identifier: FSL-1.1-MIT
from __future__ import annotations

import re
import tomllib
from pathlib import Path

from hometown_estimator import API_VERSION, SDK_VERSION


def test_the_version_is_the_one_pyproject_declares_in_the_yyyy_m_patch_scheme() -> None:
    project = tomllib.loads((Path(__file__).parents[1] / "pyproject.toml").read_text())["project"]
    assert project["version"] == SDK_VERSION
    assert re.fullmatch(r"20\d{2}\.(?:[1-9]|1[0-2])\.\d+", SDK_VERSION)


def test_an_api_version_date_is_pinned() -> None:
    assert re.fullmatch(r"20\d{2}-\d{2}-\d{2}", API_VERSION)
