# 5. The model names a sentence, the code takes the quote

**Problem.** Small models copy quotes badly: they shorten them, leave them empty or write a fragment instead of an answer.

**Options.**
1. Ask for an exact quote and refuse when it is not in the passage.
2. Number all sentences and ask for the number.

**Choice.** Option 2. The list of allowed numbers is part of the output format, so the model cannot name a source that does not exist, and the quote is always exact.

**Cost.** One statement can cite only one sentence, so a statement that joins two facts fails the check.
