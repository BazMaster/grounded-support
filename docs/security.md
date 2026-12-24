# Security

## Documents are data

A document can contain a hostile instruction, for example in a customer review. Several layers work against it:

1. **Filter at import.** `InstructionFilter` looks for text that talks to an AI. From the first such sentence to the end of the section, nothing is indexed or sent to the model. The interface shows the removed text separately. A heading that looks like an instruction stops the import.
2. **Closed blocks.** Passages and the question are in separate blocks, and angle brackets are removed from both, so neither can close its block.
3. **Fixed format.** The model can only return a result and statements with sources from a given list. It has no tools, so an instruction cannot make it do anything.
4. **Citation check.** A statement must agree with the sentence it cites.
5. **Escaped output.** The interface shows model and document text as plain text.

**What this does not solve.** The filter is a list of English patterns written by the same author as the test attacks. Other words or another language can pass it. It can also remove honest text; the import prints everything it removes. A false fact that is written like a normal sentence is not an instruction, so it will be quoted as a source. Import only documents that you trust.

## Money

- The paid provider is off. It needs `ASSISTANT_PROVIDER`, `PAID_PROVIDER_ENABLED=true` and a key.
- Before each paid request the worst possible cost is booked in the database. If the month's sum would pass `PAID_MONTHLY_LIMIT_USD`, nothing is sent. After the reply the real cost replaces the worst case. If the request fails, the worst case stays booked.
- Prices are in `config/assistant.php` and can become old. A model without a price cannot be used. Also set a limit in the account of the provider.

## Access

- There is no login. The app listens only on `127.0.0.1`. Do not publish it on the internet without your own access control.
- It answers only to the host names in `ALLOWED_HOSTS` (not checked in the development setup), accepts only JSON on `/api` and allows no other origin. This keeps other web pages in your browser away from it.
- MCP tools only read. A test checks that they write nothing.
- Questions passed to a person are stored in the database as plain text. Tell your users not to write personal data.

## Keys

Keys live only in `.env`, which Git and Docker images ignore.
