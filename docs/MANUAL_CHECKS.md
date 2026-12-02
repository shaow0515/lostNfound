# Manual checks

Use the clearly labelled local demo accounts. Create test data, not real personal information.

| Check | Action | Expected result |
| --- | --- | --- |
| Start | Run setup, then start | Login page opens, sample data is available |
| Submit | Student A submits all valid fields | Open report, details and Submitted history |
| Validation | Submit title with two characters, future date or description shorter than ten | Browser or server blocks it; no saved report |
| Photograph | Upload a JPG/PNG/WebP under 2 MB | Photograph displays in list and detail |
| Invalid upload | Upload text renamed to .jpg, or image over 2 MB | Rejected; no new report/change |
| Edit | Student A edits their own Open report | Updated data and history entry |
| Replace photo | Upload a new photograph when editing | New photograph displayed; old file removed |
| Remove photo | Select removal without a replacement | Photograph removed |
| Search | Search a title, description or location substring | Matching open reports only |
| Filters | Select category; in My Reports select status | Expected records only |
| Withdraw | Enter a 5–500 character reason and confirm | Withdrawn status, reason and retained history |
| After withdrawal | Try old edit URL and GET campus list | Editing blocked; report absent from public results |
| Ownership | Student B uses Student A's edit or withdraw URL | 404; no change |
| History privacy | Student B views A's open report | Public details visible; owner history hidden |
| CSRF | Submit a POST without the correct CSRF token | 419; no change |
| XSS | Put an HTML tag in an otherwise valid description | Text displays literally; script does not execute |
| API auth | GET API without Bearer key | 401, status F and timeStamp |
| API tracking | Correct key but no requestID/timeStamp | 422 |
| API list | Correct key and requestID | 200, status S, timeStamp, bounded open reports |
| API withdrawn | Request a withdrawn report ID | 404; no private data |
| Method | GET a withdrawal route | 405; no change |
| Real consumption | Configure a separate teammate User API and shared login | Submit/edit performs HTTP lookup, verifies response and saves |
| Upstream failure | Stop that User API while in live mode | 503; no partial report or fake-user fallback |

Screenshots useful for your own testing evidence: report creation form; successful detail page with history; updated photo; withdrawn report; My Reports filters; successful API response; live teammate service request. Capture actual results from your own environment. Do not present the demo fixture path as proof of real service consumption.
