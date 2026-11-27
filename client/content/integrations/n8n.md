---
title: n8n Integration
slug: n8n
summary: Connect OpnForm submissions to n8n and build flexible automation workflows.
icon: i-simple-icons-n8n
color: orange
featured: false
order: 8
seoTitle: n8n integration for OpnForm
seoDescription: Connect OpnForm to n8n and automate form submission workflows with your favorite apps, APIs, and internal tools.
highlights:
  - Flexible workflow automation
  - Connect apps and APIs
  - Self-hosted friendly workflows
heroImage: /img/pages/integrations/n8n-hero.webp
heroImageAlt: A form submission entering an n8n workflow with validation, an internal API, and a team notification.
published: true
---

## Build a workflow around your form data

Use an OpnForm submission as the starting point for an n8n workflow. Combine a visual flow with your own processing steps when a response needs validation, enrichment, or delivery to an internal system.

This approach suits teams that want control over the work between the form and the destination. OpnForm collects the answers; n8n handles the automation you configure after the trigger.

## n8n integration use cases

### Prepare data for an internal API

Collect an onboarding request, check the required values in your workflow, and format the data for an internal endpoint. Keep application-specific validation in the workflow or receiving service.

### Route different kinds of requests

Use a request category from the form to choose the next workflow branch. Sales inquiries might create CRM records while support questions become help desk requests.

### Enrich a lead before follow-up

Use a submitted company identifier to look up an existing record in your own systems. Pass the resulting context to the next action rather than asking the respondent to supply it again.

## Connect OpnForm to n8n

Start from the [OpnForm integration in n8n](https://n8n.io/integrations/opnform-trigger/).

1. Open n8n's OpnForm Trigger integration and add the trigger to a workflow.
2. Configure the connection and form selection using the node's instructions.
3. Capture a sample submission, inspect its data, and connect the processing and destination nodes.
4. Test each branch, then activate the workflow and monitor its executions.

## Try the client kickoff workflow

[Download the client kickoff workflow JSON](/workflows/opnform-client-kickoff.json) and import it in n8n. Choose **Execute workflow** to run the supplied Northstar website example. Open **Build kickoff handoff** to see the project, completed checklist, brief text, and a stable `collection_key`. The sample runs without credentials and sends nothing to Slack.

### Connect a live collection

1. Create a [website design questionnaire](/tools/website-design-questionnaire-generator) or a [private file collection link](/tools/file-collection-link).
2. In n8n, open **OpnForm kickoff webhook** and start listening on its **Test URL**. Keep the test listener open.
3. In your OpnForm collection, open **Integrations**, add **n8n**, and paste the Test URL. For a live project, activate the n8n workflow and use its **Production URL**.
4. Use a test collection link to supply the last required item. In the n8n execution, verify the `kickoff_brief` and map **Build kickoff handoff** to your existing workflow. Use `collection_key` to deduplicate downstream records.

The webhook responds with the structured brief. Files are listed by name in the brief. The original submission payload contains the attachment links when you need to fetch the files, and the workspace link opens the full brief for authorized users. If your workflow needs to post to Slack, connect a Slack node with your workspace credentials or use the Slack integration directly in OpnForm.

See the [n8n import instructions](https://docs.n8n.io/workflows/export-import/) and [Webhook node reference](https://docs.n8n.io/integrations/builtin/core-nodes/n8n-nodes-base.webhook/) for details on imports and test versus production URLs.

## Build a dependable workflow

Keep test and live destinations separate. Validate incoming values before calling internal APIs, and design record creation so repeating an execution does not create duplicate work. If you host n8n yourself, its trigger must be reachable by the service sending events. Actions, execution limits, and account requirements depend on your automation provider and its connected apps.

## Common questions

### Can I use a generic webhook instead?

Yes, a receiving webhook can be an alternative when it suits your n8n setup. Configure its URL in OpnForm's Webhook Notification integration and inspect the payload before mapping fields.

See [webhooks](/integrations/webhook) for a direct endpoint connection, or [Make](/integrations/make) for another visual automation approach.
