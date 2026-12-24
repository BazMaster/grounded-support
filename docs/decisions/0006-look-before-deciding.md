# 6. The model looks first, then decides, and "no" is an answer

**Problem.** The assistant refused 8 of 25 test questions that have an answer. Every time the model itself chose `no_answer`, and in 7 of the 8 cases it had the right passage.

**Options.**
1. A bigger model. Slower, and it does not fit every laptop.
2. Loosen the citation check. It was not the cause, and it protects from false answers.
3. Let the model reason freely before the answer. Too slow on a CPU.
4. Change the output format: one short sentence about the passages first, and a separate label for "the answer is no".

**Choice.** Option 4. A model writes fields in order, so the order of the fields is the order of its work. The note is never shown and never counts as evidence. Citations are checked as before.

**Cost.** More output tokens (38% on the new questions) and so more time for each answer. Fewer answers cover all meanings of an ambiguous question (1 of 4 test questions, before 2). Three new questions that v6 answered well are wrong now. The numbers are in [evaluation.md](../evaluation.md).
