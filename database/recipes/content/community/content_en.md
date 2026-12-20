# MizumeBlog
## History
### Beginnings
MizumeBlog is a personal web project that started in October 2024. I have always wanted to build a fully customized personal blog, since I didn't like any of the community content around anime and manga, which is mainly where my main interests lie, along with literary ones.

The blog began as a completely static beta built with **HTML/CSS/JS/PHP**. In mid-March/April I finally implemented a tech stack that I didn't master very well at first, but through trial and error I got used to its ecosystem.

* Laravel - Backend
* React - Frontend
* TS/PHP - Languages ES/EC

### Problems
As you can see on [GitHub](https://github.com/Mizume25/MizumeBlog), the first version was released on July 8, 2026, but before that first version there was another one that I never got around to tagging, a version that was a disaster: duplicated code, huge files, duplicated routes, disorganized and vulnerable backend logic and, above all, static content that was still there.

What's more, it was so bad that it didn't even use Laravel models. I didn't realize how useful they were until I started my company internship, where the IT training was such that, when I came back, I had a huge desire to change projects, but I started from what I had.

The next version, 1.2.0, implements a significant improvement in terms of code modularization, but it is a complete disaster in terms of scalability and still suffers from vulnerable code and, once again, from static content that never manages to settle properly.

During August, on my vacation, I released its latest version on September 5th, 1.3.0. Its improvement, although notable, was built on top of all the chaos already in place, so it was only a matter of time before I struggled to maintain it.

### About the final versions
So, after all the training I received and the lessons learned the hard way, I decided to restructure the website once and for all, adopting libraries as a main criterion, since I hadn't used any before; I realized how useful they were during technical tests. I redesigned the entire database, decoupled all the implemented logic and started from scratch.

However, I wasn't starting from a void; quite the opposite: I had built modules, reusable components and, above all, an already established entity. It was just a matter of taking all of that and making it dynamic in such a way that it would take on a more professional structure.

## What is MizumeBlog?
What began as a personal project for publishing, solely and exclusively, my own analyses has grown into a wish to share it with anyone who wants to publish their observations on whatever work they choose. This change is meant to give MizumeBlog an identity beyond my personal hobby, to set it a goal and to give it a purpose.

I don't think MizumeBlog will compete, or ever compete, with the big, established applications of the anime and manga industry, and this project is probably more of a portfolio piece of mine than a real project. Even so, I think it's worth trying: offering an accessible, good-looking and aesthetic site that might encourage someone to upload their notes is more than enough for me.

The only difference is that, for content sharing, MizumeBlog wants to provide every possible means of access in order to give credit for any use and distribution of content by authors who often go uncredited. A reporting and claims channel will be provided, along with a strict policy built on good community practices. We don't want any artist's image to circulate on our site without the corresponding credit.

## Updates
All of the app's improvements will be documented here.

### [Unreleased]

### Change - 2026-08-20
#### Fixed
Tablet interface fixed, user interface improved.


### [1.2.0] - 2026-07-16
#### Added
- Improved User Interface
    1. General page layout (TopBar + Footer)
    2. Access to the site's sections
    3. Content rendering optimization
    4. PDF download of the post content
#### Changed
- Onboarding now has 3 steps instead of 5

#### Fixed
- The cart was lost when reloading the page

### [1.1.0] - 2026-07-08
A project full of internal flaws, with a poorly accessible user interface.