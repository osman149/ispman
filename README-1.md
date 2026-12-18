::: {align="center"}
# ISPMAN --- BOL ISP Manager

### Smart ISP Management. Simplified.

**An AI-assisted ISP billing and network management platform by Baizid
Online.**

[![GitHub](https://img.shields.io/badge/GitHub-ISPMAN-181717?logo=github)](https://github.com/osman149/ispman)
[![Version](https://img.shields.io/badge/version-1.0-168BFF)](#)
[![Platform](https://img.shields.io/badge/platform-Self--Hosted-1264B5)](#)

[Explore Features](#-core-features) · [AI
Intelligence](#-ai-intelligence) · [Network
Management](#-network-management) · [Security](#-security) · [Get
Started](#-get-started)
:::

------------------------------------------------------------------------

## Overview

**ISPMAN** is a self-hosted ISP billing and AI-assisted network
management platform developed by **Baizid Online**. It brings subscriber
management, billing automation, MikroTik router control, network
monitoring, and business intelligence together in one platform.

ISPMAN is designed for internet service providers, telecom operators,
and broadband businesses that need a centralized way to manage daily
operations.

### Project Highlights

  Metric                                  Current project information
  ------------------------------------- -----------------------------
  AI development phases delivered                                   5
  Additive database migrations                                     18
  Supported LLM provider integrations                               6
  Database tables                                                 48+

## ✨ Core Features

### 1. Subscriber Management

Manage the complete subscriber lifecycle from a centralized interface.

-   Subscriber activation and suspension
-   Package assignment
-   Connection details
-   Customer account history

**Status:** Implemented

### 2. Billing & Finance

Manage recurring billing and financial operations.

-   Automated invoicing
-   Flexible billing cycles
-   Payment collection
-   Overdue payment tracking
-   Credit notes
-   Double-entry ledger

**Status:** Implemented

### 3. Package Management

Configure internet packages and billing rules.

-   Flexible package definitions
-   Calendar billing
-   Fixed-monthly billing
-   Anniversary billing
-   Pro-rating for partial billing periods

**Status:** Implemented

### 4. MikroTik Integration

Connect with MikroTik RouterOS using its API.

-   RouterOS v6 and v7 support
-   PPP and Hotspot provisioning
-   Subscriber speed changes
-   Service suspension
-   Session management

**Status:** Implemented

### 5. Network Monitoring

Monitor router health and network activity.

-   Router health scoring
-   CPU, memory, and temperature monitoring
-   Bandwidth utilization
-   Active session monitoring
-   Network incident tracking

**Status:** Implemented

### 6. AI Intelligence

Use AI-assisted tools to support ISP operations and decision-making.

-   Natural-language operational queries
-   Revenue forecasting
-   Subscriber churn prediction
-   Network anomaly detection
-   Predictive maintenance

**Status:** Implemented

## 🧠 AI Intelligence

The ISPMAN AI Intelligence Engine provides provider-independent AI
assistance for ISP operations, billing, and network management.

It can operate without an external API key by using a local
deterministic engine. External LLM providers can also be integrated.

### AI Capabilities

  -----------------------------------------------------------------------
  Capability                          Description
  ----------------------------------- -----------------------------------
  AI Management Assistant             Natural-language queries in English
                                      and Bengali

  Revenue Forecasting                 Linear-trend forecasts for
                                      financial planning

  Churn Prediction                    Identifies subscribers who may be
                                      at risk of leaving

  Anomaly Detection                   Detects unusual network behavior

  Predictive Maintenance              Helps identify bandwidth exhaustion
                                      and recurring problems

  Health Scoring                      Router health and business health
                                      scores on a 0--100 scale
  -----------------------------------------------------------------------

### AI Safety Controls

-   **Encrypted API keys:** API keys are encrypted at rest using
    AES-256-GCM and are not displayed after saving.
-   **Read-only by default:** AI diagnostics do not execute destructive
    actions on routers or billing data.
-   **Prompt-injection protection:** 16-pattern detection with audit
    logging to block jailbreak attempts.
-   **Rate limiting:** Per-user and per-provider quotas for requests,
    tokens, and USD cost ceilings.

## 🌐 Network Management

ISPMAN provides centralized MikroTik router management and network
automation.

### Network Features

-   **Direct RouterOS API:** Native integration with MikroTik RouterOS
    v6/v7.
-   **Multi-router management:** Manage 5--10 or more routers from one
    console.
-   **PPPoE subscriber management:** Create, update, and remove PPP
    secrets; assign profiles; configure rate limits and static
    addresses.
-   **Active session monitoring:** View live PPP/Hotspot sessions,
    disconnect users, and review session history.
-   **Router health:** Monitor router status and resource utilization.

> **Architecture note:** The project homepage describes both direct
> RouterOS API integration and a BOL Network Agent-based network
> architecture. Confirm the currently deployed connection model in the
> technical deployment documentation before production rollout.

## 🔐 Security

ISPMAN includes security controls intended for ISP operations and
sensitive infrastructure.

  -----------------------------------------------------------------------
  Security feature                    Description
  ----------------------------------- -----------------------------------
  Role-Based Access Control           Fine-grained permissions for admin,
                                      accountant, support, and technician
                                      roles

  Secure Authentication               Bcrypt password hashing, isolated
                                      admin and portal sessions, and CSRF
                                      protection on POST routes

  Encrypted Secrets                   AES-256-GCM encryption for stored
                                      router passwords, AI API keys, and
                                      integration secrets

  Audit Logging                       Hash-chain integrity audit logging
                                      for state changes, plus dedicated
                                      AI audit logs
  -----------------------------------------------------------------------

## 🏢 Designed for ISP Operations

ISPMAN brings the main operational areas of an ISP into one management
platform:

-   Customer and subscriber administration
-   Internet package and service management
-   Billing and collection workflows
-   Router and subscriber provisioning
-   Network monitoring and incident visibility
-   AI-assisted operational insights

## 🚀 Get Started

Visit the GitHub repository for the project source and available
deployment information:

**<https://github.com/osman149/ispman>**

The project homepage describes deployment on:

-   cPanel hosting
-   VPS infrastructure
-   Self-managed infrastructure

Refer to the repository's current technical documentation for verified
installation requirements and deployment steps.

## 🏢 About Baizid Online

**ISPMAN is developed by Baizid Online**, an internet service provider
and technology solutions company.

Website: [www.baizid.online](https://www.baizid.online)

GitHub: [github.com/osman149/ispman](https://github.com/osman149/ispman)

------------------------------------------------------------------------

::: {align="center"}
**ISPMAN v1.0**

*Smart ISP Management. Simplified.*

© 2026 Baizid Online. All rights reserved.
:::
