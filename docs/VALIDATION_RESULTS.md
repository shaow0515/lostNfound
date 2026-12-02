# Validation results

Date: 2 December 2026

Environment: PHP 8.4.27; MariaDB 11.8.9 (MySQL protocol); Linux. Dependency resolution targets PHP 8.3.37.

37 checks passed:

1. Protected page redirects to demo login
2. Demo Student A can enter
3. Invalid fields are rejected without saving
4. Validation errors preserve submitted field values
5. Renamed non-image upload is rejected
6. Valid report and photograph are saved with history
7. HTML is escaped in report output
8. Photograph is streamed with its validated MIME type
9. Search treats percent as a literal character
10. Search binds untrusted text as data
11. Another user cannot edit a report
12. Another user cannot see private history or management controls
13. Another user cannot withdraw a report
14. Invalid CSRF token is rejected
15. GET cannot withdraw a report
16. Edit form is prefilled with saved values
17. Owner can edit an open report
18. Owner can replace a photograph
19. Owner can remove a photograph
20. API rejects missing credentials with IFA error fields
21. API requires request tracking
22. Authenticated API returns paginated IFA JSON
23. API bounds the response size
24. API rejects impossible calendar timestamps
25. API excludes private identity, storage paths and history
26. Owner can withdraw a report and retain the reason
27. Withdrawn state blocks editing
28. Withdrawn state blocks a repeated withdrawal
29. Withdrawn report is private to its owner
30. Withdrawn report is excluded from matching API
31. Withdrawn report is excluded from campus search
32. Withdrawn report remains in owner history
33. Static stylesheet is available
34. Real HTTP User API client sends tracking and validates a contract stub
35. Upstream outage fails closed without saving a report
36. Mismatched upstream identity fails closed
37. Desktop and mobile pages rendered without horizontal mobile overflow

Limits: The Windows BAT files and the user’s Laragon installation have not been executed here. The HTTP User API adapter was checked against a contract stub, not the actual teammate service. Mobile and desktop rendering were checked with headless Chromium. This is local development validation, not a production audit.

The application-generated files were syntax checked. Dependency files and licenses are supplied by their respective upstream projects.
