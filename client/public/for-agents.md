# OpnForm for Agents

[For Agents](/for-agents) shows the MCP address for this instance and setup instructions for Codex, Claude Code, and Cursor. Connect over Streamable HTTP and authorize access to your workspace.

To try a private draft before connecting an account, call `create_form_draft` and then `preview_form_draft`. The [MCP draft example](/mcp#example) shows the prompt, tools, and form preview for a studio inquiry.

## Connect your website form

1. Use `list_forms` or `create_form_in_account` to select or save a form. Confirm before publishing with `publish_form`.
2. Call `get_form_integration` to get the public submission URL and field IDs. Send a JSON object with field IDs as keys using POST. The website does not need a workspace access token for a public submission.
3. Use the hosted form or embed for uploads, CAPTCHA, passwords, payments, or signatures.

[Connected contact form demo screenshot](/img/pages/for-agents/connected-contact-form.webp)

## Verify a test submission

1. Generate a UUID. Include it as `agent_test_id` in the actual submission JSON, or add it as `_agent_test_id` to the hosted form URL.
2. Submit synthetic values once from the preview page. Active notifications can run.
3. Call `get_form_test_result` with the form ID and UUID. Recheck the same UUID while the result is pending. An accepted email means the sending transport accepted it. Delivered means the receiving mail server confirmed acceptance.

The [Contact Form Tester](/tools/contact-form-tester) can generate a test UUID, open an owned form, or generate a prompt for testing a form on your own site.

[See a completed test](/tools/contact-form-tester#example) with the preview site submission and its stored receipt.

[Stored test submission demo screenshot](/img/pages/for-agents/verified-submission.webp)

## Collect preview feedback

Call `create_preview_feedback_form` or choose **Create feedback form** on [For Agents](/for-agents). Review and publish the draft, then share its link with testers. The form captures the page URL, build version, reproduction steps, and a screenshot. Call `list_submissions` with that form ID to read the feedback in your coding agent.

[Preview feedback form with an attached screenshot](/img/pages/for-agents/preview-feedback.webp)
